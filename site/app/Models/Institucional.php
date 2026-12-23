<?php

namespace App\Models;

use App\Models\Traits\MediaConvertions;
use App\Traits\SlugModelSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sluggable\HasSlug;

class Institucional extends Model implements HasMedia
{
    use HasFactory, HasSlug, InteractsWithMedia, MediaConvertions, SlugModelSettings, SoftDeletes;

    const SECTION_ABOUT = 'about';

    const SECTION_SERVICE = 'service';

    const SECTION_LUTHIER = 'luthier';

    const SECTIONS = [
        self::SECTION_ABOUT => 'Sobre',
        self::SECTION_SERVICE => 'Serviço',
        self::SECTION_LUTHIER => 'Luthier',
    ];

    const MEDIA_COLLECTION = 'institucional';

    protected $table = 'institucional';

    protected $fillable = [
        'section',
        'title',
        'description',
        'description_secondary',
        'active',
        'order',
        'slug',
    ];

    protected $slugFields = ['title'];

    protected $casts = ['active' => 'boolean'];

    // A media-library não ordena a relação; sem isso, a capa escolhida no painel não vale.
    public function media(): MorphMany
    {
        return $this->morphMany($this->getMediaModel(), 'model')->orderBy('order_column');
    }

    public function registerMediaCollections(?Media $media = null): void
    {
        $this->registerMediaConversionsToModel($media);
    }

    public function scopeSection(Builder $query, string $section): void
    {
        $query->where('section', $section)->where('active', true)->orderBy('order');
    }
}
