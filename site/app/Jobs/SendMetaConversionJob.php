<?php

namespace App\Jobs;

use App\Services\Meta\MetaConversionsApiClient;
use App\Models\MetaConversionDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendMetaConversionJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Graph API codes that mean "try again later" rather than "your payload is wrong".
     *
     * @see https://developers.facebook.com/docs/graph-api/overview/rate-limiting/
     */
    private const RETRYABLE_META_ERROR_CODES = [1, 2, 4, 17, 32, 613];

    public int $tries = 4;

    public int $timeout = 15;

    public int $uniqueFor = 3600;

    public function __construct(public readonly array $event)
    {
        $this->onQueue('analytics');
    }

    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function uniqueId(): string
    {
        return ($this->event['event_name'] ?? 'unknown') . ':' . ($this->event['event_id'] ?? 'missing');
    }

    public function handle(MetaConversionsApiClient $client): void
    {
        if (!filter_var(config('services.facebook.capi_enabled'), FILTER_VALIDATE_BOOL)) {
            MetaConversionDelivery::query()->updateOrCreate(
                ['event_id' => $this->event['event_id']],
                [
                    'event_name' => $this->event['event_name'],
                    'status' => 'skipped',
                    'skip_reason' => 'capi_disabled_at_processing',
                ],
            );

            return;
        }

        $delivery = MetaConversionDelivery::query()->firstOrCreate(
            ['event_id' => $this->event['event_id']],
            [
                'event_name' => $this->event['event_name'],
                'status' => 'processing',
            ],
        );

        if ($delivery->status === 'sent') {
            return;
        }

        $delivery->increment('attempts');
        $delivery->forceFill([
            'status' => 'processing',
            'skip_reason' => null,
            'last_attempt_at' => now(),
            'last_error' => null,
        ])->save();

        try {
            $response = $client->send($this->event);

            $delivery->forceFill([
                'status' => 'sent',
                'events_received' => isset($response['events_received']) ? (int) $response['events_received'] : null,
                'trace_id' => $response['fbtrace_id'] ?? null,
                'sent_at' => now(),
                'last_error' => null,
            ])->save();
        } catch (Throwable $exception) {
            $this->logRejection($exception);

            // A rejected payload (HTTP 4xx other than throttling) never succeeds on
            // retry, so fail it immediately instead of burning the backoff window.
            if ($this->isPermanentRejection($exception)) {
                $delivery->forceFill([
                    'status' => 'failed',
                    'last_error' => $this->safeErrorSummary($exception),
                ])->save();

                $this->fail($exception);

                return;
            }

            $delivery->forceFill([
                'status' => 'retrying',
                'last_error' => $this->safeErrorSummary($exception),
            ])->save();

            throw $exception;
        }
    }

    public function failed(Throwable $exception): void
    {
        MetaConversionDelivery::query()
            ->where('event_id', $this->event['event_id'] ?? '')
            ->update([
                'status' => 'failed',
                'last_error' => $this->safeErrorSummary($exception),
                'updated_at' => now(),
            ]);

        Log::warning('Meta CAPI event delivery failed.', [
            'event_name' => $this->event['event_name'] ?? null,
            'event_id' => $this->event['event_id'] ?? null,
            'exception' => $exception::class,
        ]);
    }

    private function isPermanentRejection(Throwable $exception): bool
    {
        if (! $exception instanceof RequestException) {
            return false;
        }

        $status = $exception->response->status();

        if ($status < 400 || $status >= 500 || $status === 429) {
            return false;
        }

        // The Graph API reports throttling as HTTP 400/403 carrying its own error
        // code instead of 429, so the status alone cannot tell a bad payload from a
        // rate limit. Treating a throttled Lead as permanent would drop it for good.
        $code = (int) $exception->response->json('error.code', 0);

        if (in_array($code, self::RETRYABLE_META_ERROR_CODES, true)) {
            return false;
        }

        // Business use case rate limits occupy the 80000-80014 range.
        return $code < 80000 || $code > 80014;
    }

    private function logRejection(Throwable $exception): void
    {
        if (! $exception instanceof RequestException) {
            return;
        }

        $error = (array) $exception->response->json('error', []);

        Log::warning('Meta CAPI rejected an event.', [
            'event_name' => $this->event['event_name'] ?? null,
            'event_id' => $this->event['event_id'] ?? null,
            'http_status' => $exception->response->status(),
            'code' => $error['code'] ?? null,
            'subcode' => $error['error_subcode'] ?? null,
            'type' => $error['type'] ?? null,
            'message' => $this->redactCredentials($error['message'] ?? null),
            'user_title' => $this->redactCredentials($error['error_user_title'] ?? null),
            'user_message' => $this->redactCredentials($error['error_user_msg'] ?? null),
            'fbtrace_id' => $error['fbtrace_id'] ?? null,
            'custom_data_keys' => array_keys($this->event['custom_data'] ?? []),
            'user_data_keys' => array_keys($this->event['user_data'] ?? []),
        ]);
    }

    /**
     * Meta echoes the offending credential back in messages such as
     * "Malformed access token EAAB...". That text reaches both the log and the
     * last_error column, which the delivery monitor renders, so strip it first.
     */
    private function redactCredentials(?string $message): ?string
    {
        if ($message === null || $message === '') {
            return $message;
        }

        $accessToken = (string) config('services.facebook.access_token');

        if ($accessToken !== '') {
            $message = str_replace($accessToken, '[redacted]', $message);
        }

        return preg_replace('/\\bEAA[A-Za-z0-9_-]{10,}/', '[redacted]', $message);
    }

    private function safeErrorSummary(Throwable $exception): string
    {
        if (! $exception instanceof RequestException) {
            return mb_substr($exception::class, 0, 255);
        }

        $error = (array) $exception->response->json('error', []);
        $summary = array_filter([
            $exception::class,
            'http_' . $exception->response->status(),
            isset($error['code']) ? 'code_' . $error['code'] : null,
            isset($error['error_subcode']) ? 'subcode_' . $error['error_subcode'] : null,
            $this->redactCredentials($error['error_user_title'] ?? $error['message'] ?? null),
            isset($error['fbtrace_id']) ? 'trace_' . $error['fbtrace_id'] : null,
        ]);

        return mb_substr(implode(':', $summary), 0, 255);
    }
}
