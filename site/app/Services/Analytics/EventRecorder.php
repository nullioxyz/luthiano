<?php

namespace App\Services\Analytics;

use App\Http\Requests\Site\AnalyticsEventRequest;
use App\Models\AnalyticsEvent;
use App\Models\AnalyticsVisitor;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/** Grava os acessos do site. Sem consentimento de medição, nada que identifique a pessoa é guardado. */
class EventRecorder
{
    public const CONSENT_EVENT = 'consent_preferences_updated';

    private const MAX_PAYLOAD_BYTES = 4096;

    private const VISIT_WINDOW_MINUTES = 30;

    public function __construct(
        private readonly DeviceDetector $devices,
        private readonly GeoLocator $geo,
        private readonly TrafficSource $sources,
    ) {}

    public function record(AnalyticsEventRequest $request): void
    {
        $data = $request->validated();
        $consent = $request->consent();
        $occurredAt = $this->occurredAt($data['occurred_at'] ?? null);

        if (! $consent['analytics']) {
            $this->recordRefusal($data['event_name'], $consent, $occurredAt);

            return;
        }

        $payload = $this->payload($data['payload'] ?? null);
        $geo = $this->geo->locate($request, $payload['timezone'] ?? null);
        $device = $this->devices->detect($request->userAgent());
        $source = $this->sources->resolve($data['page_location'] ?? null, $data['referrer'] ?? null);
        $visitorId = $data['visitor_id'] ?? $data['session_key'] ?? null;

        $isReturning = $visitorId && $this->updateVisitor($visitorId, $data['event_name'], $occurredAt, [
            'last_session_key' => $data['session_key'] ?? null,
            'last_ip_address' => $request->ip(),
            'last_country_code' => $geo['country_code'],
            'last_country_name' => $geo['country_name'],
            'last_city' => $geo['city'],
            'last_timezone' => $geo['timezone'],
            'last_browser' => $device['browser'],
            'last_os' => $device['os'],
            'last_device_type' => $device['device_type'],
            'last_referrer_host' => $source['referrer_host'],
            'last_traffic_source' => $source['traffic_source'],
            'last_utm_source' => $source['utm_source'],
            'consent_preferences' => $consent,
        ]);

        AnalyticsEvent::create([
            ...Arr::only($data, ['event_name', 'page_key', 'page_path', 'page_location', 'page_title', 'locale', 'session_key', 'referrer']),
            ...$geo,
            ...$device,
            ...$source,
            'visitor_id' => $visitorId,
            'ip_address' => $request->ip(),
            'ip_hash' => hash('sha256', $request->ip().'|'.config('app.key')),
            'source' => $data['source'] ?? 'site',
            'is_returning' => (bool) $isReturning,
            'payload' => $payload,
            'consent_preferences' => $consent,
            'occurred_at' => $occurredAt,
        ]);
    }

    /** Conta a recusa no painel, sem IP, visitante, página ou aparelho. */
    private function recordRefusal(string $eventName, array $consent, Carbon $occurredAt): void
    {
        if ($eventName !== self::CONSENT_EVENT) {
            return;
        }

        AnalyticsEvent::create([
            'event_name' => $eventName,
            'source' => 'site',
            'consent_preferences' => $consent,
            'occurred_at' => $occurredAt,
        ]);
    }

    private function occurredAt(?string $value): Carbon
    {
        // O navegador manda em UTC; o banco guarda no fuso da aplicação.
        $date = $value ? Carbon::parse($value)->setTimezone(config('app.timezone')) : now();

        return $date->between(now()->subDays(3), now()->addMinutes(10)) ? $date : now();
    }

    private function payload(?array $payload): ?array
    {
        return $payload && strlen((string) json_encode($payload)) <= self::MAX_PAYLOAD_BYTES ? $payload : null;
    }

    /** Atualiza o visitante e diz se ele já tinha visitado o site antes. */
    private function updateVisitor(string $visitorId, string $eventName, Carbon $occurredAt, array $latest): bool
    {
        return DB::transaction(function () use ($visitorId, $eventName, $occurredAt, $latest) {
            // insertOrIgnore e a trava evitam visitante duplicado quando dois eventos chegam juntos.
            AnalyticsVisitor::insertOrIgnore([
                'visitor_id' => $visitorId,
                'first_seen_at' => $occurredAt,
                'visit_count' => 0,
                'event_count' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $visitor = AnalyticsVisitor::where('visitor_id', $visitorId)->lockForUpdate()->firstOrFail();
            $lastVisit = $visitor->last_visit_started_at;
            $startsVisit = $eventName === 'site_page_view'
                && (! $lastVisit || $lastVisit->lt($occurredAt->copy()->subMinutes(self::VISIT_WINDOW_MINUTES)));

            if ($startsVisit) {
                $visitor->visit_count++;
                $visitor->last_visit_started_at = $occurredAt;
            }

            $visitor->event_count++;
            $visitor->last_seen_at = $occurredAt;
            $visitor->forceFill($latest)->save();

            return $visitor->visit_count > 1;
        }, 3);
    }
}
