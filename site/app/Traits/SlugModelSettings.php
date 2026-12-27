<?php

namespace App\Traits;

use Spatie\Sluggable\SlugOptions;

trait SlugModelSettings
{
    // A URL pública não muda quando o título é editado.
    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom($this->slugFields)
            ->saveSlugsTo('slug')
            ->slugsShouldBeNoLongerThan(90)
            ->doNotGenerateSlugsOnUpdate();
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
