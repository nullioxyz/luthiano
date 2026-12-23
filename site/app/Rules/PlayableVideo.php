<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/** Recusa vídeo em HEVC, o padrão de "alta eficiência" do iPhone, que não abre em muitos celulares Android. */
class PlayableVideo implements ValidationRule
{
    private const MAX_INDEX_SIZE = 20 * 1024 * 1024;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value instanceof UploadedFile && $value->isValid() && preg_match('/hvc1|hev1|dvh1|dvhe/', $this->index($value->getRealPath()))) {
            $fail('Este vídeo está no formato de alta eficiência (HEVC), que não abre em todos os celulares. No iPhone, use Ajustes > Câmera > Formatos > Mais Compatível e grave de novo, ou envie a versão salva pelo Instagram ou pelo WhatsApp.');
        }
    }

    /** O bloco "moov" do mp4, que descreve o vídeo sem conter as imagens. */
    private function index(string $path): string
    {
        $file = fopen($path, 'rb');

        try {
            while (strlen($header = (string) fread($file, 8)) === 8) {
                ['size' => $size, 'type' => $type] = unpack('Nsize/a4type', $header);
                $read = 8;

                if ($size === 1) {
                    $long = (string) fread($file, 8);
                    if (strlen($long) < 8) {
                        break;
                    }
                    $size = unpack('J', $long)[1];
                    $read = 16;
                }

                if ($type === 'moov') {
                    return (string) stream_get_contents($file, min(max($size - $read, 0), self::MAX_INDEX_SIZE));
                }

                if ($size < $read || fseek($file, $size - $read, SEEK_CUR) !== 0) {
                    break;
                }
            }

            return '';
        } finally {
            fclose($file);
        }
    }
}
