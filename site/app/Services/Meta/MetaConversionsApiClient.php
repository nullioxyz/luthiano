<?php

namespace App\Services\Meta;

use Illuminate\Http\Client\Factory as HttpFactory;
use RuntimeException;

class MetaConversionsApiClient
{
    public function __construct(private readonly HttpFactory $http)
    {
    }

    public function send(array $event): array
    {
        // A stray newline or space from the deployment secret is enough for Meta to
        // answer "Malformed access token", so never ship the raw value.
        $pixelId = trim((string) config('services.facebook.pixel_id'));
        $accessToken = trim((string) config('services.facebook.access_token'));

        if ($pixelId === '' || $accessToken === '') {
            throw new RuntimeException('Meta CAPI credentials are not configured.');
        }

        // A corrupted token would otherwise travel to Meta, which quotes it back in
        // the error message and leaks it into the logs. Fail here instead, and say
        // what is wrong without printing the credential.
        if (preg_match('/^[A-Za-z0-9_-]+$/', $accessToken) !== 1) {
            throw new RuntimeException(sprintf(
                'Meta CAPI access token contains characters outside [A-Za-z0-9_-] (length %d). Check the deployed secret.',
                strlen($accessToken),
            ));
        }

        $version = trim((string) config('services.facebook.graph_api_version', 'v25.0'), '/');
        $payload = [
            'data' => [$event],
            'access_token' => $accessToken,
        ];

        $testEventCode = (string) config('services.facebook.test_event_code');
        if ($testEventCode !== '') {
            $payload['test_event_code'] = $testEventCode;
        }

        return $this->http
            ->asJson()
            ->acceptJson()
            ->timeout((int) config('services.facebook.timeout', 5))
            ->post("https://graph.facebook.com/{$version}/{$pixelId}/events", $payload)
            ->throw()
            ->json();
    }
}
