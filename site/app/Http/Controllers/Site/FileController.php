<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** Entrega as fotos (/media/{uuid}?size=sm|md|lg&format=jpg|webp) e os vídeos (/media/{uuid}). */
class FileController extends Controller
{
    /** Cada resposta de vídeo leva no máximo este trecho; o navegador pede o seguinte sozinho. */
    private const VIDEO_CHUNK = 2 * 1024 * 1024;

    public function index(Request $request, string $uuid): Response
    {
        $media = Media::findByUuid($uuid) ?? abort(404);

        if (str_starts_with((string) $media->mime_type, 'video/')) {
            return $this->video($media, $request);
        }

        $conversion = $this->conversion($media, $request);

        $response = new StreamedResponse(headers: [
            'Content-Type' => match (true) {
                $conversion === '' => $media->mime_type ?? 'application/octet-stream',
                str_ends_with($conversion, '-webp') => 'image/webp',
                default => 'image/jpeg',
            },
        ]);
        $response->setEtag(md5("{$media->uuid}|{$conversion}|{$media->updated_at?->timestamp}"));
        $response->setLastModified($media->updated_at);
        $response->setPublic()->setMaxAge(31536000)->setImmutable();

        if ($response->isNotModified($request)) {
            return $response;
        }

        $stream = $this->open($media, $conversion);

        return $response->setCallback(function () use ($stream) {
            fpassthru($stream);
            fclose($stream);
        });
    }

    /**
     * No Spaces, o celular busca o vídeo direto de lá, sem passar pelo servidor do site. No disco
     * local, sai em trechos, para um vídeo aberto não prender o PHP até o fim.
     */
    private function video(Media $media, Request $request): Response
    {
        $disk = Storage::disk($media->disk);
        $path = $media->getPathRelativeToRoot();

        if (config("filesystems.disks.{$media->disk}.driver") !== 'local') {
            return redirect()->away($disk->temporaryUrl($path, now()->addHours(6)))->setPrivate()->setMaxAge(3600);
        }

        abort_unless($disk->exists($path), 404);

        if (preg_match('/^bytes=(\d+)-(\d*)$/', (string) $request->header('Range'), $range)) {
            $last = $range[1] + self::VIDEO_CHUNK - 1;
            $request->headers->set('Range', "bytes={$range[1]}-".($range[2] === '' ? $last : min($last, (int) $range[2])));
        }

        return response()->file($disk->path($path), ['Content-Type' => 'video/mp4', 'Cache-Control' => 'public, max-age=31536000, immutable']);
    }

    /** O tamanho pedido, ou o mais próximo já processado. Vazio é o arquivo original. */
    private function conversion(Media $media, Request $request): string
    {
        $size = $request->string('size', 'lg')->value();
        $webp = $request->query('format') === 'webp';

        return collect($webp ? ["{$size}-webp", $size] : [$size, "{$size}-webp"])
            ->first(fn (string $name) => $media->hasGeneratedConversion($name), '');
    }

    /** @return resource */
    private function open(Media $media, string $conversion)
    {
        $disk = $conversion === '' ? $media->disk : ($media->conversions_disk ?: $media->disk);

        try {
            // O caminho vem da media-library, que já considera a pasta do projeto (MEDIA_PREFIX).
            $stream = Storage::disk($disk)->readStream($media->getPathRelativeToRoot($conversion));
        } catch (Throwable $error) {
            Log::warning('Não foi possível abrir a foto.', ['uuid' => $media->uuid, 'disk' => $disk, 'error' => $error->getMessage()]);
            abort(404);
        }

        return $stream ?: abort(404);
    }
}
