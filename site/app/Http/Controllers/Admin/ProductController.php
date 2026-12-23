<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Product;
use App\Repositories\Category\CategoryRepository;
use App\Repositories\Product\ProductRepository;
use App\Strategies\Files\MediaUploadStrategy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductRepository $productRepo,
        private readonly CategoryRepository $categoryRepo,
        private readonly MediaUploadStrategy $mediaUploadStrategy,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Product/Index', [
            'products' => $this->productRepo
                ->with(['category'])
                ->orderBy('order', 'asc')
                ->orderBy('id', 'asc')
                ->paginate(80),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Product/Create', [
            'categories' => $this->categoryRepo->toSelectCategories(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = $this->productRepo->create([
            ...$this->attributesFrom($request),
            'order' => (int) Product::max('order') + 1,
        ]);
        $this->uploadFiles($request, $product);

        return redirect()->route('product.index')->with('success', 'Peça salva.');
    }

    public function edit(Product $product): Response
    {
        return Inertia::render('Product/Edit', [
            'product' => $product->load('media'),
            'categories' => $this->categoryRepo->toSelectCategories(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->productRepo->update($product->id, $this->attributesFrom($request, $product));
        $this->uploadFiles($request, $product);

        return redirect()->route('product.index')->with('success', 'Peça salva.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->productRepo->destroy($product->id);

        return redirect()->route('product.index')->with('success', 'Peça excluída.');
    }

    public function sort(Request $request): HttpResponse
    {
        $data = $request->validate([
            'order' => ['required', 'array'],
            'order.*.id' => ['required', 'integer'],
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data['order'] as $position => $row) {
                Product::whereKey($row['id'])->update(['order' => $position + 1]);
            }
        });

        return response()->noContent();
    }

    public function destroyFile(int $fileId, Product $product): HttpResponse
    {
        $media = $this->mediaUploadStrategy->getMediaById($fileId, $product);
        abort_unless($media, 404);

        $this->mediaUploadStrategy->delete($media);

        return response()->noContent();
    }

    private function attributesFrom(ProductRequest $request, ?Product $product = null): array
    {
        return [
            ...Arr::except($request->validated(), ['files', 'sold']),
            // Preserva a data da venda ao editar uma peça já vendida.
            'sold_at' => $request->boolean('sold') ? ($product?->sold_at ?? now()) : null,
        ];
    }

    private function uploadFiles(ProductRequest $request, Product $product): void
    {
        $this->mediaUploadStrategy->uploadAsync(
            $request->validated('files') ?? [],
            $product,
            Product::MEDIA_COLLECTION,
        );
    }
}
