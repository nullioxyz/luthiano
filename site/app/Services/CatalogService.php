<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Institucional;
use App\Models\Product;
use App\Models\SiteSetting;
use Illuminate\Support\Collection;

/** Tudo o que as páginas públicas leem do acervo passa por aqui. */
class CatalogService
{
    private ?Collection $categories = null;

    public function settings(): SiteSetting
    {
        return SiteSetting::current();
    }

    /** Conteúdos do site agrupados pela chave de config('site.sections'). */
    public function sections(): Collection
    {
        return Institucional::active()->with('media')->get()->groupBy('section');
    }

    /** Categorias ativas com as peças que estão no ar, na ordem do admin. */
    public function categories(): Collection
    {
        return $this->categories ??= $this->loadCategories()
            ->filter(fn (Category $category) => $category->products->isNotEmpty())
            ->values();
    }

    public function products(): Collection
    {
        return $this->categories()->flatMap->products;
    }

    public function navigation(): Collection
    {
        return $this->categories()->map(fn (Category $category) => [
            'title' => $category->title,
            'slug' => $category->slug,
            'count' => $category->products->count(),
        ]);
    }

    /** As peças do carrossel da abertura: em destaque e ainda à venda, na ordem do admin. */
    public function featured(int $limit = 5): Collection
    {
        return $this->available()->where('featured', true)->sortBy('order')->take($limit)->values();
    }

    /** As últimas que chegaram, sem repetir as que já estão na abertura. */
    public function recent(int $limit = 8): Collection
    {
        return $this->available()->sortByDesc('created_at')->take($limit)
            ->whereNotIn('id', $this->featured()->pluck('id'))
            ->values();
    }

    public function find(string $slug): ?Product
    {
        return $this->products()->firstWhere('slug', $slug);
    }

    /** Peças à venda, primeiro as da mesma categoria e de preço mais próximo. */
    public function related(Product $product, int $limit = 4): Collection
    {
        return $this->available()
            ->reject(fn (Product $other) => $other->slug === $product->slug)
            ->sortBy([
                fn (Product $a, Product $b) => ($a->category_id !== $product->category_id) <=> ($b->category_id !== $product->category_id),
                fn (Product $a, Product $b) => abs($a->price - $product->price) <=> abs($b->price - $product->price),
            ])
            ->take($limit)
            ->values();
    }

    protected function loadCategories(): Collection
    {
        return Category::where('active', true)
            ->with(['products' => fn ($query) => $query->active()->with('media')->orderBy('order')->orderBy('id')])
            ->orderBy('order')
            ->get();
    }

    private function available(): Collection
    {
        return $this->products()->reject(fn (Product $product) => $product->isSold());
    }
}
