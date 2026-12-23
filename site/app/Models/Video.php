<?php

namespace App\Models;

use App\Models\Traits\HasPhotos;
use App\Traits\SlugModelSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Sluggable\HasSlug;

/** Vídeo da oficina. Fica na tabela `institucional`, que já tem todos os campos, com seção própria. */
class Video extends Model implements HasMedia
{
    use HasFactory, HasSlug, SlugModelSettings, SoftDeletes;
    use HasPhotos {
        registerMediaConversions as registerPhotoConversions;
    }

    const SECTION = 'video';

    /** A capa segue as regras das fotos; o vídeo é guardado como veio. */
    const MEDIA_COLLECTION = 'video-cover';

    const FILE_COLLECTION = 'video';

    protected $table = 'institucional';

    protected $fillable = ['title', 'description', 'active'];

    protected $attributes = ['section' => self::SECTION];

    protected $slugFields = ['title'];

    protected $casts = ['active' => 'boolean'];

    protected static function booted(): void
    {
        static::addGlobalScope('videos', fn (Builder $query) => $query->where('section', self::SECTION));
    }

    /** No ar e com o arquivo: sem ele, não há o que mostrar. */
    public function scopePublished(Builder $query): void
    {
        $query->where('active', true)
            ->whereHas('media', fn (Builder $media) => $media->where('collection_name', self::FILE_COLLECTION));
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::MEDIA_COLLECTION)->singleFile();
        $this->addMediaCollection(self::FILE_COLLECTION)->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        if ($media?->collection_name !== self::FILE_COLLECTION) {
            $this->registerPhotoConversions($media);
        }
    }

    /** O que as telas precisam: os textos e os arquivos já separados. */
    public function summary(): array
    {
        $file = fn (string $collection) => $this->getFirstMedia($collection)?->only('uuid');

        return [
            ...$this->only('id', 'slug', 'title', 'description', 'active'),
            'file' => $file(self::FILE_COLLECTION),
            'cover' => $file(self::MEDIA_COLLECTION),
        ];
    }
}
