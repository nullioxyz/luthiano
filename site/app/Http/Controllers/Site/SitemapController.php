<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\CatalogService;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(CatalogService $catalog): Response
    {
        $urls = collect([['loc' => route('home.index')], ['loc' => route('site.catalog')]])
            ->concat($catalog->pages()->map(fn (array $page) => ['loc' => url($page['url'])]))
            ->concat($catalog->videos()->map(fn (array $video) => ['loc' => route('site.video', $video['slug'])]))
            ->concat($catalog->products()->map(fn (Product $product) => [
                'loc' => route('site.product', $product->slug),
                'lastmod' => $product->updated_at?->toDateString(),
            ]))
            ->map(fn (array $url) => '  <url><loc>'.e($url['loc']).'</loc>'
                .(isset($url['lastmod']) ? "<lastmod>{$url['lastmod']}</lastmod>" : '').'</url>');

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
            .$urls->implode("\n")."\n</urlset>\n";

        return response($xml)->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
