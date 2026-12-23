<?php

namespace App\Services;

use App\Jobs\UploadMediaJob;
use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\MediaLibrary\HasMedia;

/** Envio, ordem e remoção das fotos de qualquer model com HasPhotos. */
class PhotoService
{
    /**
     * Guarda os arquivos e deixa o processamento para a fila.
     *
     * @param  array<int, UploadedFile>  $files
     */
    public function add(HasMedia $model, array $files): void
    {
        // O mesmo disco das fotos, e não o do servidor: a fila pode rodar em outra máquina.
        $disk = config('media-library.disk_name');
        $folder = trim(config('media-library.prefix').'/temp_uploads', '/');

        foreach ($files as $file) {
            $path = $file->storeAs($folder.'/'.Str::uuid(), $file->getClientOriginalName(), $disk);

            if (! $path) {
                throw new RuntimeException("Não foi possível guardar a foto no disco {$disk}.");
            }

            UploadMediaJob::dispatch($model, $path, $disk);
        }
    }

    public function remove(HasMedia $model, int $mediaId): void
    {
        $model->media()->findOrFail($mediaId)->delete();
    }

    /** @param  array<int, array{id: int, order_column: int}>  $order */
    public function sort(array $order): void
    {
        DB::transaction(function () use ($order) {
            foreach ($order as $row) {
                Media::whereKey($row['id'])->update(['order_column' => $row['order_column']]);
            }
        });
    }
}
