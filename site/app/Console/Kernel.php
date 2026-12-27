<?php

namespace App\Console;

use App\Models\AnalyticsEvent;
use App\Models\AnalyticsVisitor;
use App\Models\MetaConversionDelivery;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Esta agenda precisa de `schedule:run` a cada minuto; a fila, de um worker sempre ligado.
        $schedule->call(function () {
            MetaConversionDelivery::where('created_at', '<', now()->subDays(
                max(1, config('services.facebook.delivery_retention_days'))
            ))->delete();
        })->dailyAt('03:30')->name('purge-meta-conversion-deliveries');

        $schedule->call(function () {
            $limit = now()->subDays(max(30, config('site.tracking_retention_days')));

            AnalyticsEvent::where('occurred_at', '<', $limit)->delete();
            AnalyticsVisitor::where('last_seen_at', '<', $limit)->delete();
        })->dailyAt('03:35')->name('purge-analytics');

        $schedule->command('queue:prune-failed --hours=168')
            ->dailyAt('03:45')
            ->name('prune-failed-queue-jobs');
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
