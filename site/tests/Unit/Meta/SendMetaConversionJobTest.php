<?php

namespace Tests\Unit\Meta;

use App\Jobs\SendMetaConversionJob;
use App\Models\MetaConversionDelivery;
use App\Services\Meta\MetaConversionsApiClient;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class SendMetaConversionJobTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        config()->set('services.facebook.capi_enabled', true);
        DB::purge('sqlite');

        Schema::create('meta_conversion_deliveries', function (Blueprint $table) {
            $table->id();
            $table->uuid('event_id')->unique();
            $table->string('event_name');
            $table->string('status')->default('processing');
            $table->string('skip_reason')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->unsignedSmallInteger('events_received')->nullable();
            $table->string('trace_id')->nullable();
            $table->string('last_error')->nullable();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_it_records_a_successful_delivery_without_storing_the_event_payload(): void
    {
        $client = $this->mock(MetaConversionsApiClient::class);
        $client->shouldReceive('send')->once()->andReturn([
            'events_received' => 1,
            'fbtrace_id' => 'trace-123',
        ]);

        $event = $this->event();
        (new SendMetaConversionJob($event))->handle($client);

        $delivery = MetaConversionDelivery::query()->firstOrFail();
        $this->assertSame('sent', $delivery->status);
        $this->assertSame(1, $delivery->attempts);
        $this->assertSame(1, $delivery->events_received);
        $this->assertSame('trace-123', $delivery->trace_id);
        $this->assertArrayNotHasKey('user_data', $delivery->getAttributes());
    }

    public function test_it_records_retry_and_final_failure_without_exception_messages(): void
    {
        $client = $this->mock(MetaConversionsApiClient::class);
        $exception = new RuntimeException('secret data that must not be persisted');
        $client->shouldReceive('send')->once()->andThrow($exception);
        $job = new SendMetaConversionJob($this->event());

        try {
            $job->handle($client);
            $this->fail('The job should rethrow delivery failures for the queue retry mechanism.');
        } catch (RuntimeException $caught) {
            $this->assertSame($exception, $caught);
        }

        $delivery = MetaConversionDelivery::query()->firstOrFail();
        $this->assertSame('retrying', $delivery->status);
        $this->assertSame(RuntimeException::class, $delivery->last_error);
        $this->assertStringNotContainsString('secret data', $delivery->last_error);

        $job->failed($exception);
        $this->assertSame('failed', $delivery->fresh()->status);
    }

    public function test_it_fails_a_rejected_payload_immediately_and_keeps_the_meta_error_code(): void
    {
        $exception = new RequestException(new Response(new \GuzzleHttp\Psr7\Response(400, [], json_encode([
            'error' => [
                'message' => 'Invalid parameter',
                'type' => 'OAuthException',
                'code' => 100,
                'error_subcode' => 2804003,
                'error_user_title' => 'Unexpected key "page_key"',
                'fbtrace_id' => 'AbCdEf123',
            ],
        ]))));

        $client = $this->mock(MetaConversionsApiClient::class);
        $client->shouldReceive('send')->once()->andThrow($exception);

        (new SendMetaConversionJob($this->event()))->handle($client);

        $delivery = MetaConversionDelivery::query()->firstOrFail();
        $this->assertSame('failed', $delivery->status);
        $this->assertStringContainsString('http_400', $delivery->last_error);
        $this->assertStringContainsString('code_100', $delivery->last_error);
        $this->assertStringContainsString('subcode_2804003', $delivery->last_error);
        $this->assertStringContainsString('AbCdEf123', $delivery->last_error);
    }

    public function test_it_retries_a_throttled_request(): void
    {
        $exception = new RequestException(new Response(new \GuzzleHttp\Psr7\Response(429, [], json_encode([
            'error' => ['message' => 'Too many calls', 'code' => 4],
        ]))));

        $client = $this->mock(MetaConversionsApiClient::class);
        $client->shouldReceive('send')->once()->andThrow($exception);

        try {
            (new SendMetaConversionJob($this->event()))->handle($client);
            $this->fail('A throttled request should be rethrown so the queue retries it.');
        } catch (RequestException $caught) {
            $this->assertSame($exception, $caught);
        }

        $this->assertSame('retrying', MetaConversionDelivery::query()->firstOrFail()->status);
    }

    #[DataProvider('throttlingErrorCodes')]
    public function test_it_retries_throttling_reported_as_http_400(int $code): void
    {
        $exception = new RequestException(new Response(new \GuzzleHttp\Psr7\Response(400, [], json_encode([
            'error' => [
                'message' => 'Application request limit reached',
                'type' => 'OAuthException',
                'code' => $code,
            ],
        ]))));

        $client = $this->mock(MetaConversionsApiClient::class);
        $client->shouldReceive('send')->once()->andThrow($exception);

        try {
            (new SendMetaConversionJob($this->event()))->handle($client);
            $this->fail('Throttling must be rethrown so the event is retried, not failed.');
        } catch (RequestException $caught) {
            $this->assertSame($exception, $caught);
        }

        $this->assertSame('retrying', MetaConversionDelivery::query()->firstOrFail()->status);
    }

    public static function throttlingErrorCodes(): array
    {
        return [
            'app limit' => [4],
            'user limit' => [17],
            'page limit' => [32],
            'custom limit' => [613],
            'ads management buc' => [80004],
        ];
    }

    public function test_it_stores_a_multibyte_error_summary_without_breaking_the_column(): void
    {
        $exception = new RequestException(new Response(new \GuzzleHttp\Psr7\Response(400, [], json_encode([
            'error' => [
                'code' => 100,
                // A long localised title is what forces the 255 cut; a byte-wise
                // substr would slice a character in half and make MySQL reject it.
                'error_user_title' => str_repeat('invalido-parâmetro-não-suportado ', 20),
            ],
        ]))));

        $client = $this->mock(MetaConversionsApiClient::class);
        $client->shouldReceive('send')->once()->andThrow($exception);

        (new SendMetaConversionJob($this->event()))->handle($client);

        $lastError = MetaConversionDelivery::query()->firstOrFail()->last_error;
        $this->assertLessThanOrEqual(255, mb_strlen($lastError));
        $this->assertSame($lastError, mb_convert_encoding($lastError, 'UTF-8', 'UTF-8'));
    }

    public function test_it_never_persists_the_access_token_returned_in_a_meta_error(): void
    {
        config()->set('services.facebook.access_token', 'EAAtokenFalsoParaTeste123456789');

        $exception = new RequestException(new Response(new \GuzzleHttp\Psr7\Response(400, [], json_encode([
            'error' => [
                // Meta quotes the credential straight back at us.
                'message' => 'Malformed access token EAAtokenFalsoParaTeste123456789',
                'code' => 190,
            ],
        ]))));

        $client = $this->mock(MetaConversionsApiClient::class);
        $client->shouldReceive('send')->once()->andThrow($exception);

        (new SendMetaConversionJob($this->event()))->handle($client);

        $delivery = MetaConversionDelivery::query()->firstOrFail();
        $this->assertSame('failed', $delivery->status);
        $this->assertStringNotContainsString('EAAtokenFalso', $delivery->last_error);
        $this->assertStringContainsString('[redacted]', $delivery->last_error);
        $this->assertStringContainsString('code_190', $delivery->last_error);
    }

    public function test_it_does_not_resend_an_event_that_was_already_accepted(): void
    {
        MetaConversionDelivery::query()->create([
            'event_id' => $this->event()['event_id'],
            'event_name' => 'Lead',
            'status' => 'sent',
            'attempts' => 1,
            'events_received' => 1,
            'sent_at' => now(),
        ]);

        $client = $this->mock(MetaConversionsApiClient::class);
        $client->shouldNotReceive('send');

        (new SendMetaConversionJob($this->event()))->handle($client);

        $delivery = MetaConversionDelivery::query()->firstOrFail();
        $this->assertSame(1, $delivery->attempts);
        $this->assertSame('sent', $delivery->status);
    }

    public function test_it_marks_a_queued_event_as_skipped_if_capi_is_disabled_before_processing(): void
    {
        config()->set('services.facebook.capi_enabled', false);

        $client = $this->mock(MetaConversionsApiClient::class);
        $client->shouldNotReceive('send');

        (new SendMetaConversionJob($this->event()))->handle($client);

        $this->assertDatabaseHas('meta_conversion_deliveries', [
            'event_id' => $this->event()['event_id'],
            'status' => 'skipped',
            'skip_reason' => 'capi_disabled_at_processing',
            'attempts' => 0,
        ]);
    }

    private function event(): array
    {
        return [
            'event_name' => 'Lead',
            'event_id' => '68f1597d-476a-4b66-ae82-90c8f31bb585',
            'user_data' => [
                'em' => hash('sha256', 'lead@example.com'),
            ],
        ];
    }
}
