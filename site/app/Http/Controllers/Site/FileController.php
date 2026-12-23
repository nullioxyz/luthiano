<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileController extends Controller
{
    public function index(Request $request)
    {
        $media = Media::findByUuid($request->uuid);
        if (!$media) abort(404);

        // ===== 1) Decidir qual conversão entregar =====
        // Prioridade: ?conversion=... > (size+format) > negociação pelo Accept > original
        $explicitConversion = $request->query('conversion'); // ex.: "lg-webp"
        $size = $request->query('size');                     // sm|md|lg
        $format = $request->query('format');                 // avif|webp|jpg
        $isFormatExplicit = $request->has('format');

        // Para URLs com "size" (cards/galeria), nunca inferir formato por Accept.
        // Isso evita cair no original quando AVIF não existe.
        if (!$format) {
            if ($size) {
                $format = 'jpg';
            } else {
                $accept = strtolower($request->header('Accept', ''));
                if (str_contains($accept, 'image/avif')) {
                    $format = 'avif';
                } elseif (str_contains($accept, 'image/webp')) {
                    $format = 'webp';
                } else {
                    $format = 'jpg';
                }
            }
        }

        if (!$size && !$explicitConversion) {
            $size = 'lg';
        }

        $conversion = $explicitConversion ?: ($size ? ($format === 'jpg' ? $size : "{$size}-{$format}") : null);

        // ===== 2) Calcular caminho no disk =====
        $disk = Storage::disk($media->disk);

        // original
        $originalPath = "{$media->id}/{$media->file_name}";
        $pathToServe  = $originalPath;
        $mimeType     = $media->mime_type ?? $disk->mimeType($originalPath) ?? 'application/octet-stream';

        if ($conversion) {
            $basename = pathinfo($media->file_name, PATHINFO_FILENAME);
            $candidateConversions = [];

            if ($explicitConversion) {
                $candidateConversions[] = $explicitConversion;
            } elseif ($size) {
                if ($isFormatExplicit) {
                    $candidateConversions[] = $format === 'jpg' ? $size : "{$size}-{$format}";
                } else {
                    // Sem formato explícito, prioriza JPEG da conversão de tamanho.
                    $candidateConversions[] = $size;
                }

                // Fallbacks seguros sem voltar para original pesado.
                if (!in_array("{$size}-webp", $candidateConversions, true)) {
                    $candidateConversions[] = "{$size}-webp";
                }
                if (!in_array($size, $candidateConversions, true)) {
                    $candidateConversions[] = $size;
                }
            }

            foreach ($candidateConversions as $candidate) {
                $candidateExt = str_ends_with($candidate, '-webp') ? 'webp'
                    : (str_ends_with($candidate, '-avif') ? 'avif' : 'jpg');
                $convPath = "{$media->id}/conversions/{$basename}-{$candidate}.{$candidateExt}";

                if ($this->diskExists($disk, $convPath)) {
                    $pathToServe = $convPath;
                    $mimeType = $this->mimeForExt($candidateExt);
                    break;
                }
            }
        }

        if (!$this->diskExists($disk, $pathToServe)) abort(404);

        // ===== 3) Cache headers (ETag / Last-Modified / 304) =====
        $lastModifiedTs = optional($media->updated_at)->timestamp ?? time();
        // ETag diferente para cada conversão/arquivo
        $etag = sprintf('W/"%s-%s-%s"', $media->uuid, $pathToServe, $lastModifiedTs);

        // 304 se cliente já tem em cache
        $ifNoneMatch     = $request->header('If-None-Match');
        $ifModifiedSince = $request->header('If-Modified-Since');

        if (($ifNoneMatch && trim($ifNoneMatch) === $etag) ||
            ($ifModifiedSince && @strtotime($ifModifiedSince) === $lastModifiedTs)) {
            return response('', 304)
                ->header('ETag', $etag)
                ->header('Last-Modified', gmdate('D, d M Y H:i:s', $lastModifiedTs) . ' GMT')
                ->header('Cache-Control', 'public, max-age=31536000, immutable');
        }

        // ===== 4) Stream (não carrega em memória) =====
        try {
            $stream = $disk->readStream($pathToServe);
        } catch (\Throwable $e) {
            Log::warning('FileController: falha ao abrir stream de mídia.', [
                'uuid' => $media->uuid,
                'disk' => $media->disk,
                'path' => $pathToServe,
                'error' => $e->getMessage(),
                'previous' => optional($e->getPrevious())->getMessage(),
            ]);
            abort(404);
        }

        if ($stream === false) abort(404);

        return new StreamedResponse(function () use ($stream) {
            fpassthru($stream);
            if (is_resource($stream)) fclose($stream);
        }, 200, [
            'Content-Type'  => $mimeType,
            'ETag'          => $etag,
            'Last-Modified' => gmdate('D, d M Y H:i:s', $lastModifiedTs) . ' GMT',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }

    /**
     * Storage::exists()/fileExists() não são cobertos pelo "throw => false" do
     * config/filesystems.php (isso só se aplica a put/get/delete). Uma falha de
     * rede/credencial no S3/Spaces derruba a request inteira com 500 se não for
     * capturada aqui. Trata qualquer erro de checagem como "não existe" e loga
     * a causa real pra investigação, em vez de estourar pro usuário.
     */
    private function diskExists(Filesystem $disk, string $path): bool
    {
        try {
            return $disk->exists($path);
        } catch (\Throwable $e) {
            Log::warning('FileController: falha ao checar existência de mídia.', [
                'path' => $path,
                'error' => $e->getMessage(),
                'previous' => optional($e->getPrevious())->getMessage(),
            ]);

            return false;
        }
    }

    private function extForFormat(string $format): string
    {
        return match (strtolower($format)) {
            'avif' => 'avif',
            'webp' => 'webp',
            default => 'jpg',
        };
    }

    private function mimeForExt(string $ext): string
    {
        return match (strtolower($ext)) {
            'avif' => 'image/avif',
            'webp' => 'image/webp',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            default => 'application/octet-stream',
        };
    }
}
