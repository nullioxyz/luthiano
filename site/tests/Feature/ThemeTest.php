<?php

namespace Tests\Feature;

use App\Models\AnalyticsEvent;
use App\Models\AnalyticsVisitor;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_theme_has_the_files_the_application_needs(): void
    {
        $themes = glob(resource_path('themes/*'), GLOB_ONLYDIR);
        $this->assertContains(resource_path('themes/'.config('site.theme')), $themes);

        foreach ($themes as $theme) {
            foreach (['theme.js', 'theme.css', 'Pages/Site/Home.jsx', 'Pages/Site/Catalog.jsx', 'Pages/Site/Product.jsx', 'Pages/Site/ProductNotFound.jsx', 'Pages/Site/NotFound.jsx', 'Pages/Site/About.jsx', 'Pages/Site/Services.jsx', 'Pages/Site/Videos.jsx', 'Pages/Site/VideoPlayer.jsx'] as $file) {
                $this->assertFileExists("{$theme}/{$file}");
            }
        }
    }

    public function test_tracking_settings_reach_only_the_public_pages(): void
    {
        $this->get('/')->assertDontSee('window.trackingConfig', false);

        config(['site.tracking' => true]);
        $this->get('/')->assertSee('window.trackingConfig', false);
        $this->get(route('login'))->assertDontSee('window.trackingConfig', false);
    }

    public function test_panel_shows_the_numbers(): void
    {
        $visit = ['source' => 'site', 'occurred_at' => now(), 'session_key' => 'a', 'page_path' => '/acervo', 'country_code' => 'BR', 'country_name' => 'Brasil'];
        AnalyticsEvent::create(['event_name' => 'site_page_view', ...$visit]);
        AnalyticsEvent::create(['event_name' => 'generate_lead', ...$visit]);
        foreach ([true, false, false] as $allowed) {
            AnalyticsEvent::create(['event_name' => 'consent_preferences_updated', 'source' => 'site', 'occurred_at' => now(), 'consent_preferences' => ['analytics' => $allowed, 'marketing' => false]]);
        }
        AnalyticsVisitor::create(['visitor_id' => 'x', 'visit_count' => 3, 'first_seen_at' => now(), 'last_seen_at' => now()]);

        $this->actingAs(User::factory()->create())->getJson(route('analytics.metrics'))
            ->assertOk()
            ->assertJsonPath('online_users', 1)
            ->assertJsonPath('whatsapp_clicks_24h', 1)
            ->assertJsonPath('top_pages.0.label', '/acervo')
            ->assertJsonPath('top_countries.0.label', 'Brasil')
            ->assertJsonPath('visits_per_person.1.total', 1)
            ->assertJsonPath('consent.analytics_allowed', 1)
            ->assertJsonPath('consent.analytics_denied', 2);
    }

    public function test_old_visits_are_deleted(): void
    {
        foreach ([200, 10] as $days) {
            AnalyticsEvent::create(['event_name' => 'site_page_view', 'source' => 'site', 'occurred_at' => now()->subDays($days)]);
            AnalyticsVisitor::create(['visitor_id' => "v{$days}", 'last_seen_at' => now()->subDays($days)]);
        }

        collect(app(Schedule::class)->events())->firstWhere('description', 'purge-analytics')->run($this->app);

        $this->assertSame(1, AnalyticsEvent::count());
        $this->assertSame('v10', AnalyticsVisitor::sole()->visitor_id);
    }
}
