<?php

namespace App\Services;

use App\Models\MetaConversionDelivery;
use Illuminate\Support\Facades\Schema;

class MetaDeliveryMonitorService
{
    private const STATUSES = ['queued', 'processing', 'sent', 'retrying', 'failed', 'skipped'];

    public function snapshot(int $limit = 100): array
    {
        $counts = array_fill_keys(self::STATUSES, 0);

        if (! Schema::hasTable('meta_conversion_deliveries')) {
            return [
                'available' => false,
                'counts' => [...$counts, 'leads' => 0],
                'deliveries' => [],
                'updated_at' => now()->toIso8601String(),
            ];
        }

        $recent = MetaConversionDelivery::query()->where('created_at', '>=', now()->subDay());

        $byStatus = (clone $recent)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total)
            ->all();

        return [
            'available' => true,
            'counts' => [
                ...array_replace($counts, array_intersect_key($byStatus, $counts)),
                'leads' => (clone $recent)->where('event_name', 'Lead')->count(),
            ],
            'deliveries' => MetaConversionDelivery::query()
                ->latest()
                ->latest('id')
                ->limit($limit)
                ->get()
                ->map(fn (MetaConversionDelivery $delivery) => [
                    'id' => $delivery->id,
                    'event_id' => $delivery->event_id,
                    'event_name' => $delivery->event_name,
                    'status' => $delivery->status,
                    'skip_reason' => $delivery->skip_reason,
                    'attempts' => (int) $delivery->attempts,
                    'events_received' => $delivery->events_received,
                    'last_error' => $delivery->last_error,
                    'created_at' => $delivery->created_at?->toIso8601String(),
                    'queued_at' => $delivery->queued_at?->toIso8601String(),
                    'last_attempt_at' => $delivery->last_attempt_at?->toIso8601String(),
                    'sent_at' => $delivery->sent_at?->toIso8601String(),
                ])
                ->all(),
            'updated_at' => now()->toIso8601String(),
        ];
    }
}
