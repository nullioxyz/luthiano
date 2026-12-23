<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\CatalogService;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(CatalogService $catalog): Response
    {
        $featured = $catalog->featured();

        return Inertia::render('Site/Home', [
            ...$catalog->layout(),
            'featured' => $featured,
            'recent' => $catalog->recent(),
            'products' => $catalog->showcase(),
            'totals' => $catalog->totals($catalog->products()),
            'sections' => $catalog->sections(),
            'meta_image' => $featured->first()?->media->first(),
        ]);
    }
}
