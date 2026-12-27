<?php

namespace Tests\Feature\Admin;

use App\Models\MetaConversionDelivery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MetaDeliveryMonitorTest extends TestCase
{
    use RefreshDatabase;

    public function test_meta_delivery_monitor_requires_authentication(): void
    {
        $this->get(route('meta-deliveries.index'))->assertRedirect(route('login'));
        $this->getJson(route('meta-deliveries.data'))->assertUnauthorized();
    }

    public function test_admin_sees_recent_deliveries_and_their_status(): void
    {
        $this->delivery('Lead', 'sent', ['events_received' => 1]);
        $this->delivery('Lead', 'failed', ['last_error' => 'http_400']);
        $this->delivery('PageView', 'skipped', ['skip_reason' => 'capi_disabled_at_processing']);

        // Fora da janela de 24 horas: aparece na lista, não nos contadores.
        $this->travel(-3)->days();
        $old = $this->delivery('Lead', 'sent');
        $this->travelBack();

        $this->actingAs(User::factory()->superAdmin()->create());

        $this->get(route('meta-deliveries.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('MetaDeliveries/Index')
            ->where('metaDeliveries.available', true)
            ->where('metaDeliveries.counts.leads', 2)
            ->where('metaDeliveries.counts.sent', 1)
            ->where('metaDeliveries.counts.failed', 1)
            ->where('metaDeliveries.counts.skipped', 1)
            ->has('metaDeliveries.deliveries', 4)
            ->where('metaDeliveries.deliveries.0.skip_reason', 'capi_disabled_at_processing')
            ->where('metaDeliveries.deliveries.3.id', $old->id));

        $this->getJson(route('meta-deliveries.data'))->assertOk()->assertJsonPath('counts.leads', 2);
    }

    private function delivery(string $event, string $status, array $data = []): MetaConversionDelivery
    {
        return MetaConversionDelivery::query()->create([
            'event_id' => (string) Str::uuid(),
            'event_name' => $event,
            'status' => $status,
            ...$data,
        ]);
    }
}
