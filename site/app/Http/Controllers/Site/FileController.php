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

/** Entrega as fotos: /media/{uuid}?size=sm|md|lg&format=jpg|webp. */
class FileController extends Controller
{
    public function index(Request $request, string $uuid): Response
    {
        $media = Media::findByUuid($uuid) ?? abort(404);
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
