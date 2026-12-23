<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Product;
use App\Repositories\Category\CategoryRepository;
use App\Repositories\Product\ProductRepository;
use App\Services\PhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    private const PER_PAGE = 80;

    public function __construct(
        private readonly ProductRepository $productRepo,
        private readonly CategoryRepository $categoryRepo,
        private readonly PhotoService $photos,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Product/Index', [
            'products' => $this->productRepo
                ->with(['category', 'media'])
                ->orderBy('order', 'asc')
                ->orderBy('id', 'asc')
                ->paginate(self::PER_PAGE),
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
        $this->photos->add($product, $request->validated('files') ?? []);

        return redirect()->route('product.index')->with('success', 'Cadastro salvo.');
    }

    public function edit(Product $product): Response
    {
        return Inertia::render('Product/Edit', [
            'product' => $product->load('media'),
            'position' => $this->productRepo->position($product),
            'total' => Product::count(),
            'categories' => $this->categoryRepo->toSelectCategories(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->productRepo->update($product->id, $this->attributesFrom($request, $product));
        $this->photos->add($product, $request->validated('files') ?? []);

        if ($position = $request->validated('position')) {
            $this->productRepo->moveTo($product, (int) $position);
        }

        // Volta para a página da lista em que a peça está.
        $page = (int) ceil($this->productRepo->position($product) / self::PER_PAGE);

        return redirect()->route('product.index', $page > 1 ? ['page' => $page] : [])->with('success', 'Cadastro salvo.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->productRepo->destroy($product->id);

        return redirect()->route('product.index')->with('success', 'Cadastro excluído.');
    }

    public function sort(Request $request): HttpResponse
    {
        $data = $request->validate([
            'order' => ['required', 'array'],
            'order.*.id' => ['required', 'integer'],
        ]);

        $this->productRepo->reorder(array_column($data['order'], 'id'));

        return response()->noContent();
    }

    public function destroyFile(int $fileId, Product $product): HttpResponse
    {
        $this->photos->remove($product, $fileId);

        return response()->noContent();
    }

    private function attributesFrom(ProductRequest $request, ?Product $product = null): array
    {
        return [
            ...Arr::except($request->validated(), ['files', 'sold', 'position']),
            // Preserva a data da venda ao editar uma peça já vendida.
            'sold_at' => $request->boolean('sold') ? ($product?->sold_at ?? now()) : null,
        ];
    }
}
