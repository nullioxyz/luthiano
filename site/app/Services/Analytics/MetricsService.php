<?php

namespace App\Services\Analytics;

use App\Models\AnalyticsEvent;
use App\Models\AnalyticsVisitor;
use App\Models\MetaConversionDelivery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Números das telas Início e Visitas. */
class MetricsService
{
    private const PAGE_VIEW = 'site_page_view';

    private const WHATSAPP_CLICK = 'generate_lead';

    /** Quais integrações estão de fato ligadas neste ambiente. */
    public function tracking(): array
    {
        $facebook = config('services.facebook');
        $google = config('services.google_analytics');
        $runs = (bool) config('site.tracking');

        return [
            'ga_enabled' => $runs && $google['enabled'] && filled($google['measurement_id']),
            'meta_enabled' => $runs && $facebook['pixel_enabled'] && filled($facebook['pixel_id']),
            'meta_capi_enabled' => $runs && $facebook['capi_enabled']
                && filled($facebook['pixel_id']) && filled($facebook['access_token']),
        ];
    }

    public function build(): array
    {
        $day = now()->subDay();
        $week = now()->subDays(7);
        $month = now()->subDays(30);

        return [
            'online_users' => $this->events(self::PAGE_VIEW, now()->subMinutes(5))->distinct()->count('session_key'),
            'page_views_24h' => $this->events(self::PAGE_VIEW, $day)->count(),
            'whatsapp_clicks_24h' => $this->events(self::WHATSAPP_CLICK, $day)->count(),
            'whatsapp_clicks_30d' => $this->events(self::WHATSAPP_CLICK, $month)->count(),
            'new_visitors_7d' => AnalyticsVisitor::where('first_seen_at', '>=', $week)->count(),
            'returning_visitors_7d' => AnalyticsVisitor::where('last_seen_at', '>=', $week)->where('visit_count', '>', 1)->count(),
            'meta_capi_deliveries_24h' => $this->deliveries($day),
            'top_pages' => $this->top($this->events(self::PAGE_VIEW, $day), 'page_path'),
            'top_events' => $this->top(AnalyticsEvent::where('event_name', '!=', self::PAGE_VIEW)->where('occurred_at', '>=', $day), 'event_name'),
            'top_countries' => $this->top($this->events(self::PAGE_VIEW, $week), 'country_code', 'country_name'),
            'top_cities' => $this->top($this->events(self::PAGE_VIEW, $week), 'city'),
            'top_traffic_sources' => $this->top($this->events(self::PAGE_VIEW, $week), 'traffic_source'),
            'devices' => $this->top($this->events(self::PAGE_VIEW, $week), 'device_type'),
            'browsers' => $this->top($this->events(self::PAGE_VIEW, $week), 'browser'),
            'access_by_hour' => $this->byHour($day),
            'visits_per_person' => $this->visitsPerPerson($month),
            'consent' => $this->consent($month),
            'latest_events' => AnalyticsEvent::latest('occurred_at')->limit(10)->get([
                'event_name', 'page_path', 'country_code', 'city', 'browser', 'device_type', 'traffic_source', 'ip_address', 'occurred_at',
            ]),
            'updated_at' => now()->toIso8601String(),
        ];
    }

    private function events(string $name, Carbon $since): Builder
    {
        return AnalyticsEvent::where('event_name', $name)->where('occurred_at', '>=', $since);
    }

    /** Os valores mais frequentes de uma coluna, no formato {label, total} das listas do painel. */
    private function top(Builder $query, string $column, ?string $labelColumn = null): Collection
    {
        $label = $labelColumn ? "COALESCE(MAX({$labelColumn}), {$column})" : $column;

        return $query->whereNotNull($column)
            ->toBase()
            ->selectRaw("{$label} as label, COUNT(*) as total")
            ->groupBy($column)
            ->orderByDesc('total')
            ->limit(8)
            ->get();
    }

    private function byHour(Carbon $since): Collection
    {
        $totals = $this->events(self::PAGE_VIEW, $since)
            ->selectRaw('HOUR(occurred_at) as hour, COUNT(*) as total')
            ->groupBy('hour')
            ->pluck('total', 'hour');

        return collect(range(0, 23))->map(fn (int $hour) => [
            'label' => sprintf('%02d:00', $hour),
            'total' => (int) ($totals[$hour] ?? 0),
        ]);
    }

    private function visitsPerPerson(Carbon $since): Collection
    {
        $ranges = [
            '1 visita' => [0, 1],
            '2 a 3 visitas' => [2, 3],
            '4 a 7 visitas' => [4, 7],
            '8 ou mais visitas' => [8, PHP_INT_MAX],
        ];

        return collect($ranges)->map(fn (array $range, string $label) => [
            'label' => $label,
            'total' => AnalyticsVisitor::where('last_seen_at', '>=', $since)->whereBetween('visit_count', $range)->count(),
        ])->values();
    }

    /** Quantas vezes cada opção do aviso de cookies foi escolhida. */
    private function consent(Carbon $since): array
    {
        $count = fn (string $kind, bool $allowed) => $this->events(EventRecorder::CONSENT_EVENT, $since)
            ->where("consent_preferences->{$kind}", $allowed)
            ->count();

        return [
            'analytics_allowed' => $count('analytics', true),
            'analytics_denied' => $count('analytics', false),
            'marketing_allowed' => $count('marketing', true),
            'marketing_denied' => $count('marketing', false),
        ];
    }

    private function deliveries(Carbon $since): array
    {
        $totals = MetaConversionDelivery::where('created_at', '>=', $since)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect(['sent', 'retrying', 'failed'])
            ->mapWithKeys(fn (string $status) => [$status => (int) ($totals[$status] ?? 0)])
            ->all();
    }
}
