<?php

namespace App\Services\Meta;

use App\Jobs\SendMetaConversionJob;
use App\Models\MetaConversionDelivery;

class MetaLeadDeliveryService
{
    /**
     * Registra o Lead (clique no WhatsApp) antes de enviá-lo, para que ele apareça
     * no monitor mesmo que a fila esteja parada. O event_id repetido não reenvia.
     */
    public function recordAndDispatch(array $event): MetaConversionDelivery
    {
        $delivery = MetaConversionDelivery::query()->firstOrCreate(
            ['event_id' => $event['event_id']],
            [
                'event_name' => $event['event_name'],
                'status' => 'queued',
                'queued_at' => now(),
            ],
        );

        if ($delivery->wasRecentlyCreated) {
            SendMetaConversionJob::dispatchAfterResponse($event);
        }

        return $delivery;
    }
}
