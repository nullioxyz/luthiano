<?php

namespace App\Models;

use App\Traits\SlugModelSettings;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Sluggable\HasSlug;

class Category extends Model
{
    use HasFactory, HasSlug, SlugModelSettings, SoftDeletes;

    protected $table = 'category';

    protected $fillable = ['title', 'active', 'order', 'slug'];

    protected $slugFields = ['title'];

    protected $casts = ['active' => 'boolean'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id');
    }
}
