<?php

namespace Tests\Unit\Meta;

use App\Services\Meta\MetaEventPayloadBuilder;
use Illuminate\Http\Request;
use Tests\TestCase;

class MetaEventPayloadBuilderTest extends TestCase
{
    public function test_it_hashes_customer_data_and_keeps_the_event_id(): void
    {
        $request = Request::create('https://luthiano.test/meta/events', 'POST', server: [
            'REMOTE_ADDR' => '203.0.113.10',
            'HTTP_USER_AGENT' => 'Meta CAPI test agent',
        ]);

        $event = app(MetaEventPayloadBuilder::class)->build(
            eventName: 'Lead',
            eventId: 'd16b6651-8a03-4ca9-bc85-fc3e7bb0c8e7',
            eventSourceUrl: 'https://luthiano.test/acervo/example',
            request: $request,
            userData: [
                'em' => ' Test@Example.COM ',
                'ph' => '+39 (333) 123-4567',
                'fn' => 'Rafáel',
                'ct' => 'La Spezia',
                'fbp' => 'fb.1.123.456',
            ],
        );

        $this->assertSame('Lead', $event['event_name']);
        $this->assertSame('d16b6651-8a03-4ca9-bc85-fc3e7bb0c8e7', $event['event_id']);
        $this->assertSame('website', $event['action_source']);
        $this->assertSame('https://luthiano.test/acervo/example', $event['event_source_url']);
        $this->assertSame(hash('sha256', 'test@example.com'), $event['user_data']['em']);
        $this->assertSame(hash('sha256', '393331234567'), $event['user_data']['ph']);
        $this->assertSame(hash('sha256', 'rafael'), $event['user_data']['fn']);
        $this->assertSame(hash('sha256', 'laspezia'), $event['user_data']['ct']);
        $this->assertSame('fb.1.123.456', $event['user_data']['fbp']);
        $this->assertSame('203.0.113.10', $event['user_data']['client_ip_address']);
    }

    public function test_it_keeps_non_standard_custom_data_inside_custom_properties(): void
    {
        $request = Request::create('https://luthiano.test/meta/events', 'POST');

        $event = app(MetaEventPayloadBuilder::class)->build(
            eventName: 'ViewContent',
            eventId: '4701904a-cec5-4f22-9183-b7f266805531',
            eventSourceUrl: 'https://luthiano.test',
            request: $request,
            customData: [
                'content_name' => 'Example',
                'page_key' => 'product_detail',
                'locale' => 'pt',
            ],
        );

        $this->assertSame('Example', $event['custom_data']['content_name']);
        $this->assertArrayNotHasKey('page_key', $event['custom_data']);
        $this->assertSame(
            ['page_key' => 'product_detail', 'locale' => 'pt'],
            $event['custom_data']['custom_properties'],
        );
    }

    public function test_it_drops_click_ids_that_do_not_match_the_format_meta_accepts(): void
    {
        $request = Request::create('https://luthiano.test/meta/events', 'POST');

        $event = app(MetaEventPayloadBuilder::class)->build(
            eventName: 'PageView',
            eventId: '4701904a-cec5-4f22-9183-b7f266805531',
            eventSourceUrl: 'https://luthiano.test',
            request: $request,
            userData: [
                'fbp' => 'fb.1.1700000000000.1234567890',
                'fbc' => 'IwAR0-raw-fbclid-without-prefix',
            ],
        );

        $this->assertSame('fb.1.1700000000000.1234567890', $event['user_data']['fbp']);
        $this->assertArrayNotHasKey('fbc', $event['user_data']);
    }

    public function test_it_does_not_include_empty_or_unknown_user_fields(): void
    {
        $request = Request::create('https://luthiano.test/meta/events', 'POST');

        $event = app(MetaEventPayloadBuilder::class)->build(
            eventName: 'PageView',
            eventId: '4701904a-cec5-4f22-9183-b7f266805531',
            eventSourceUrl: 'https://luthiano.test',
            request: $request,
            userData: ['em' => null, 'untrusted' => 'must-not-be-sent'],
        );

        $this->assertArrayNotHasKey('em', $event['user_data']);
        $this->assertArrayNotHasKey('untrusted', $event['user_data']);
    }
}
