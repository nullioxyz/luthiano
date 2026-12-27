<?php

namespace Tests\Feature;

use App\Jobs\SendMetaConversionJob;
use App\Models\MetaConversionDelivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MetaTrackingControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_accepts_a_consented_browser_event_and_dispatches_capi_after_response(): void
    {
        config()->set('app.url', 'https://luthiano.test');
        config()->set('services.facebook.capi_enabled', true);
        Bus::fake();

        $response = $this->withServerVariables([
            'REMOTE_ADDR' => '203.0.113.20',
            'HTTP_USER_AGENT' => 'Browser test agent',
        ])->postJson($this->endpoint(), [
            'event_name' => 'ViewContent',
            'event_id' => 'e2053506-75d0-4625-9979-6ce7790531f2',
            'event_source_url' => 'https://luthiano.test/acervo/example',
            'marketing_consent' => true,
            'fbp' => 'fb.1.123.456',
            'custom_data' => [
                'content_ids' => ['/acervo/example'],
                'content_type' => 'product',
                'content_name' => 'Example',
                'content_category' => 'Guitarras',
                'not_allowed' => 'must not be forwarded',
            ],
        ]);

        $response->assertAccepted()->assertJson([
            'accepted' => true,
            'event_id' => 'e2053506-75d0-4625-9979-6ce7790531f2',
        ]);

        Bus::assertDispatchedAfterResponse(SendMetaConversionJob::class, function ($job) {
            return $job->event['event_name'] === 'ViewContent'
                && $job->event['event_id'] === 'e2053506-75d0-4625-9979-6ce7790531f2'
                && $job->event['user_data']['fbp'] === 'fb.1.123.456'
                && ! array_key_exists('not_allowed', $job->event['custom_data']);
        });
    }

    public function test_it_does_not_dispatch_when_capi_is_disabled(): void
    {
        config()->set('app.url', 'https://luthiano.test');
        config()->set('services.facebook.capi_enabled', false);
        Bus::fake();

        $this->postJson($this->endpoint(), [
            'event_name' => 'PageView',
            'event_id' => '4701904a-cec5-4f22-9183-b7f266805531',
            'event_source_url' => 'https://luthiano.test',
            'marketing_consent' => true,
        ])->assertAccepted()->assertJson(['accepted' => false, 'reason' => 'disabled']);

        Bus::assertNotDispatched(SendMetaConversionJob::class);
    }

    public function test_it_rejects_events_without_marketing_consent(): void
    {
        config()->set('app.url', 'https://luthiano.test');
        config()->set('services.facebook.capi_enabled', true);
        Bus::fake();

        $this->postJson($this->endpoint(), [
            'event_name' => 'PageView',
            'event_id' => '4701904a-cec5-4f22-9183-b7f266805531',
            'event_source_url' => 'https://luthiano.test',
            'marketing_consent' => false,
        ])->assertUnprocessable()->assertJsonValidationErrors('marketing_consent');

        Bus::assertNotDispatched(SendMetaConversionJob::class);
    }

    public function test_a_whatsapp_click_records_and_dispatches_one_lead(): void
    {
        config()->set('app.url', 'https://luthiano.test');
        config()->set('services.facebook.capi_enabled', true);
        Bus::fake();

        $payload = [
            'event_name' => 'Lead',
            'event_id' => '4701904a-cec5-4f22-9183-b7f266805531',
            'event_source_url' => 'https://luthiano.test/acervo/example',
            'marketing_consent' => true,
            'custom_data' => ['content_ids' => ['example'], 'content_name' => 'Example'],
        ];

        // O navegador pode repetir o envio: o mesmo event_id conta uma vez só.
        $this->postJson($this->endpoint(), $payload)->assertAccepted()->assertJson(['accepted' => true]);
        $this->postJson($this->endpoint(), $payload)->assertAccepted();

        $delivery = MetaConversionDelivery::sole();
        $this->assertSame('Lead', $delivery->event_name);
        $this->assertSame('queued', $delivery->status);
        $this->assertNotNull($delivery->queued_at);
        $this->assertCount(1, Bus::dispatchedAfterResponse(SendMetaConversionJob::class));
    }

    public function test_a_whatsapp_click_reaches_facebook_and_the_monitor(): void
    {
        config([
            'app.url' => 'https://luthiano.test',
            'queue.default' => 'sync',
            'services.facebook.capi_enabled' => true,
            'services.facebook.pixel_id' => '123',
            'services.facebook.access_token' => 'token-de-teste',
            'services.facebook.test_event_code' => 'TEST1',
        ]);
        Http::preventStrayRequests();
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1])]);

        $this->postJson($this->endpoint(), [
            'event_name' => 'Lead',
            'event_id' => '4701904a-cec5-4f22-9183-b7f266805531',
            'event_source_url' => 'https://luthiano.test/acervo/example',
            'marketing_consent' => true,
        ])->assertAccepted();

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/123/events')
            && $request['test_event_code'] === 'TEST1'
            && $request['data'][0]['event_name'] === 'Lead');
        $this->assertSame('sent', MetaConversionDelivery::sole()->status);
    }

    public function test_it_rejects_events_from_the_removed_contact_form(): void
    {
        config()->set('app.url', 'https://luthiano.test');
        config()->set('services.facebook.capi_enabled', true);
        Bus::fake();

        $this->postJson($this->endpoint(), [
            'event_name' => 'ContactFormStarted',
            'event_id' => '4701904a-cec5-4f22-9183-b7f266805531',
            'event_source_url' => 'https://luthiano.test',
            'marketing_consent' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors('event_name');
    }

    public function test_it_rejects_an_event_source_from_another_host(): void
    {
        config()->set('app.url', 'https://luthiano.test');
        config()->set('services.facebook.capi_enabled', true);
        Bus::fake();

        $this->postJson($this->endpoint(), [
            'event_name' => 'PageView',
            'event_id' => '4701904a-cec5-4f22-9183-b7f266805531',
            'event_source_url' => 'https://attacker.example',
            'marketing_consent' => true,
        ])->assertForbidden();

        Bus::assertNotDispatched(SendMetaConversionJob::class);
    }

    public function test_it_rejects_a_cross_origin_browser_request(): void
    {
        config()->set('app.url', 'https://luthiano.test');
        config()->set('services.facebook.capi_enabled', true);
        Bus::fake();

        $this->withHeader('Origin', 'https://attacker.example')
            ->postJson($this->endpoint(), [
                'event_name' => 'PageView',
                'event_id' => '4701904a-cec5-4f22-9183-b7f266805531',
                'event_source_url' => 'https://luthiano.test',
                'marketing_consent' => true,
            ])->assertForbidden();

        Bus::assertNotDispatched(SendMetaConversionJob::class);
    }

    private function endpoint(): string
    {
        return route('meta.events', absolute: false);
    }
}
