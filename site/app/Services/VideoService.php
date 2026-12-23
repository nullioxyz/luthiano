<?php

namespace App\Services;

use App\Models\Video;
use Illuminate\Http\UploadedFile;

/** Guarda o arquivo e a capa de um vídeo. Nada é convertido no servidor: a capa vem pronta do navegador. */
class VideoService
{
    public function attach(Video $video, ?UploadedFile $file, ?UploadedFile $cover): void
    {
        if ($file) {
            $video->addMedia($file)
                ->usingFileName('video.mp4')
                // O .mov do iPhone tem o mesmo conteúdo de um mp4, e assim todo navegador aceita.
                ->addCustomHeaders(['ContentType' => 'video/mp4', 'CacheControl' => 'max-age=31536000'])
                ->toMediaCollection(Video::FILE_COLLECTION);
        }

        if ($cover) {
            $video->addMedia($cover)
                ->usingFileName('capa.'.$cover->guessExtension())
                ->toMediaCollection(Video::MEDIA_COLLECTION);
        }
    }
}
