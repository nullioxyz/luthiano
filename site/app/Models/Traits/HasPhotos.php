<?php

namespace App\Models\Traits;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** Fotos da media-library. O model define a constante MEDIA_COLLECTION e implementa HasMedia. */
trait HasPhotos
{
    use InteractsWithMedia;

    /**
     * Largura de cada tamanho, do menor para o maior; o mesmo mapa está em resources/js/helpers/images.js.
     * Ao mudar, gere os arquivos que faltam: php artisan media-library:regenerate --only-missing
     */
    public const PHOTO_SIZES = ['thumb' => 200, 'xs' => 480, 'sm' => 768, 'md' => 1280, 'lg' => 1920];

    // A media-library não ordena a relação; sem isso, a capa escolhida no painel não vale.
    public function media(): MorphMany
    {
        return $this->morphMany($this->getMediaModel(), 'model')->orderBy('order_column');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (self::PHOTO_SIZES as $size => $width) {
            $this->addMediaConversion($size)->width($width)->format('jpg')->quality(78);
            $this->addMediaConversion("{$size}-webp")->width($width)->format('webp')->quality(72);
        }
    }
}
