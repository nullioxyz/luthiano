<?php

namespace App\Models;

use App\Models\Traits\HasPhotos;
use App\Traits\SlugModelSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\Sluggable\HasSlug;

class Institucional extends Model implements HasMedia
{
    use HasFactory, HasPhotos, HasSlug, SlugModelSettings, SoftDeletes;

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

    /** Os vídeos usam a mesma tabela, pelo model Video. */
    protected static function booted(): void
    {
        static::addGlobalScope('without-videos', fn (Builder $query) => $query->where('section', '!=', Video::SECTION));
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('active', true)->orderBy('order')->orderBy('id');
    }
}
