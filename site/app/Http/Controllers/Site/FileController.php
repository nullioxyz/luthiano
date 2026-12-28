<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** Entrega as fotos (/media/{uuid}?size=thumb|xs|sm|md|lg&format=jpg|webp) e os vídeos (/media/{uuid}). */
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

        [$conversion, $exact] = $this->conversion($media, $request);

        $response = new StreamedResponse(headers: [
            'Content-Type' => match (true) {
                $conversion === '' => $media->mime_type ?? 'application/octet-stream',
                str_ends_with($conversion, '-webp') => 'image/webp',
                default => 'image/jpeg',
            },
        ]);
        $response->setEtag(md5("{$media->uuid}|{$conversion}|{$media->updated_at?->timestamp}"));
        $response->setLastModified($media->updated_at);
        // Enquanto o tamanho pedido não fica pronto na fila, ninguém guarda o substituto por muito tempo.
        $response->setPublic()->setMaxAge($exact ? 31536000 : 60)->setImmutable($exact);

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
     * No Spaces, quem busca e entrega o arquivo é o Nginx (docker/production/nginx.conf), sem prender o
     * PHP nem mostrar o endereço de origem. No disco local, sai em trechos, pelo mesmo motivo.
     */
    private function video(Media $media, Request $request): Response
    {
        $disk = Storage::disk($media->disk);
        $path = $media->getPathRelativeToRoot();

        if (config("filesystems.disks.{$media->disk}.driver") !== 'local') {
            return response('', 200, [
                'Content-Type' => 'video/mp4',
                'X-Accel-Redirect' => '/_origem',
                'X-Origem' => $disk->temporaryUrl($path, now()->addHours(6)),
                'X-Arquivo' => $media->uuid,
            ]);
        }

        abort_unless($disk->exists($path), 404);

        if (preg_match('/^bytes=(\d+)-(\d*)$/', (string) $request->header('Range'), $range)) {
            $last = $range[1] + self::VIDEO_CHUNK - 1;
            $request->headers->set('Range', "bytes={$range[1]}-".($range[2] === '' ? $last : min($last, (int) $range[2])));
        }

        return response()->file($disk->path($path), ['Content-Type' => 'video/mp4', 'Cache-Control' => 'public, max-age=31536000, immutable']);
    }

    /**
     * O tamanho pedido ou, se ainda não foi processado, o próximo maior. Vazio é o arquivo original.
     *
     * @return array{string, bool} a conversão e se ela é exatamente a pedida
     */
    private function conversion(Media $media, Request $request): array
    {
        $sizes = array_keys(Product::PHOTO_SIZES);
        $size = $request->string('size', 'lg')->value();
        $position = array_search($size, $sizes, true);
        $candidates = $position === false ? [$size] : array_slice($sizes, $position);
        $webp = $request->query('format') === 'webp';

        $names = collect($candidates)->flatMap(fn (string $name) => $webp ? ["{$name}-webp", $name] : [$name, "{$name}-webp"]);
        $found = $names->first(fn (string $name) => $media->hasGeneratedConversion($name), '');

        return [$found, $found === $names->first()];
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
