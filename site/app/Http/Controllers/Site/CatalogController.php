<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\CatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class CatalogController extends Controller
{
    /** Quantas peças por vez; o navegador pede no máximo isto (resources/js/helpers/batches.js). */
    private const BATCH = 12;

    public function __construct(private readonly CatalogService $catalog) {}

    /** A página recebe os ids de toda a lista, já na ordem, e só as primeiras peças; o resto vem por batch(). */
    public function index(Request $request): Response
    {
        $shared = $this->catalog->layout();
        $category = $shared['navigation']->firstWhere('slug', $request->query('categoria'));
        $order = in_array($request->query('ordem'), ['menor', 'maior'], true) ? $request->query('ordem') : '';
        $products = $this->catalog->listing($category['slug'] ?? null, $order);
        $ids = $products->pluck('id');

        return Inertia::render('Site/Catalog', [
            ...$shared,
            'category' => $category,
            'order' => $order,
            'ids' => $ids,
            'products' => $this->catalog->productsByIds($ids->take(self::BATCH)),
            'totals' => $this->catalog->totals($products),
            'meta_title' => config('site.titles.catalog'),
        ]);
    }

    public function batch(string $ids): JsonResponse
    {
        return response()->json($this->catalog->productsByIds(collect(explode(',', $ids))->take(self::BATCH)));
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
            'photo_sizes' => config('site.product_photo_sizes'),
            'related' => $this->catalog->related($product),
            'meta_title' => trim("{$product->brand} {$product->title}"),
            'meta_description' => Str::limit($product->description ?: $product->subtitle, 160) ?: null,
            'meta_image' => $product->media->first(),
        ]);
    }
}
