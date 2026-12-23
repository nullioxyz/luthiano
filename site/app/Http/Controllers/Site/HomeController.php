<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Institucional;
use App\Services\CatalogService;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(CatalogService $catalog): Response
    {
        $featured = $catalog->featured();

        return Inertia::render('Site/Home', [
            'site' => $catalog->settings(),
            'navigation' => $catalog->navigation(),
            'featured' => $featured,
            'recent' => $catalog->recent(),
            'categories' => $catalog->categories(),
            'about' => $catalog->sections(Institucional::SECTION_ABOUT)->first(),
            'services' => $catalog->sections(Institucional::SECTION_SERVICE),
            'luthier' => $catalog->sections(Institucional::SECTION_LUTHIER)->first(),
            'meta_image' => $featured->first()?->media->first(),
        ]);
    }
}
