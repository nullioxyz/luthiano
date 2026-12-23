<?php

namespace App\Models;

use App\Models\Traits\MediaConvertions;
use App\Traits\SlugModelSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sluggable\HasSlug;

class Product extends Model implements HasMedia
{
    use HasFactory, HasSlug, InteractsWithMedia, MediaConvertions, SlugModelSettings, SoftDeletes;

    const MEDIA_COLLECTION = 'product';

    protected $table = 'product';

    protected $fillable = [
        'category_id',
        'title',
        'subtitle',
        'brand',
        'type',
        'description',
        'price',
        'specs',
        'badges',
        'max_installments',
        'payment_note',
        'active',
        'featured',
        'sold_at',
        'order',
        'slug',
    ];

    protected $slugFields = ['brand', 'title'];

    protected $casts = [
        'price' => 'decimal:2',
        'specs' => 'array',
        'badges' => 'array',
        'max_installments' => 'integer',
        'active' => 'boolean',
        'featured' => 'boolean',
        'sold_at' => 'datetime',
    ];

    // A media-library não ordena a relação; sem isso, a capa escolhida no painel não vale.
    public function media(): MorphMany
    {
        return $this->morphMany($this->getMediaModel(), 'model')->orderBy('order_column');
    }

    public function registerMediaCollections(?Media $media = null): void
    {
        $this->registerMediaConversionsToModel($media);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }

    public function scopeFeatured(Builder $query): void
    {
        $query->where('featured', true);
    }

    public function scopeAvailable(Builder $query): void
    {
        $query->whereNull('sold_at');
    }

    public function isSold(): bool
    {
        return $this->sold_at !== null;
    }

    /**
     * Condições de pagamento da peça, com o padrão do site onde ela não define a sua.
     *
     * @return array{installments: int, interest_free: bool, note: ?string}
     */
    public function paymentTerms(SiteSetting $settings): array
    {
        return [
            'installments' => $this->max_installments ?? $settings->max_installments,
            'interest_free' => $settings->interest_free,
            'note' => $this->payment_note ?? $settings->payment_note,
        ];
    }
}
