<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\HasMedia;
use Throwable;

class UploadMediaJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(
        private HasMedia $model,
        private string $path,
        private string $disk,
    ) {
        $this->onConnection(config('media-library.queue_connection_name'));
    }

    public function handle(): void
    {
        // Sem o arquivo, a media-library lança erro e o envio aparece como falho na fila.
        $this->model
            ->addMediaFromDisk($this->path, $this->disk)
            ->toMediaCollection($this->model::MEDIA_COLLECTION);

        // O arquivo já saiu daqui; sobra só a pasta temporária.
        Storage::disk($this->disk)->deleteDirectory(dirname($this->path));
    }

    public function failed(Throwable $error): void
    {
        Log::error('Foto não processada.', [
            'model' => $this->model::class,
            'id' => $this->model->getKey(),
            'path' => $this->path,
            'error' => $error->getMessage(),
        ]);
    }
}
