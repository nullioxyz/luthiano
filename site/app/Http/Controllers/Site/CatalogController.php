<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\CatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class CatalogController extends Controller
{
    public function __construct(private readonly CatalogService $catalog) {}

    public function index(): Response
    {
        return Inertia::render('Site/Catalog', [
            ...$this->catalog->layout(),
            'categories' => $this->catalog->categories(),
            'meta_title' => config('site.titles.catalog'),
        ]);
    }

    public function show(Request $request, string $slug): Response|HttpResponse
    {
        $shared = $this->catalog->layout();
        $product = $this->catalog->find($slug);

        if (! $product) {
            return Inertia::render('Site/ProductNotFound', [...$shared, 'meta_title' => config('site.titles.not_found')])
                ->toResponse($request)
                ->setStatusCode(404);
        }

        // Sem as peças da categoria: elas já vêm em `related`, e a página não usa o resto.
        $category = $this->catalog->categories()->firstWhere('id', $product->category_id);
        $product->setRelation('category', $category->withoutRelations());

        return Inertia::render('Site/Product', [
            ...$shared,
            'product' => $product,
            'payment' => $product->paymentTerms($shared['site']),
            'related' => $this->catalog->related($product),
            'meta_title' => trim("{$product->brand} {$product->title}"),
            'meta_description' => Str::limit($product->description ?: $product->subtitle, 160) ?: null,
            'meta_image' => $product->media->first(),
        ]);
    }
}
