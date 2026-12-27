<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Institucional;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\Video;
use Illuminate\Support\Collection;

/** Tudo o que as páginas públicas leem do acervo passa por aqui. */
class CatalogService
{
    /** O que basta para escolher e ordenar as peças. Fotos e textos vêm depois, por load(). */
    private const LIST_COLUMNS = ['id', 'category_id', 'slug', 'price', 'featured', 'sold_at', 'order', 'created_at', 'updated_at'];

    private ?Collection $categories = null;

    private ?Collection $sections = null;

    /** O que o cabeçalho e o rodapé de toda página pública usam. */
    public function layout(): array
    {
        return ['site' => $this->settings(), 'navigation' => $this->navigation(), 'pages' => $this->pages()];
    }

    public function settings(): SiteSetting
    {
        return SiteSetting::current();
    }

    /** Conteúdos do site agrupados pela chave de config('site.sections'). */
    public function sections(): Collection
    {
        return $this->sections ??= Institucional::active()->with('media')->get()->toBase()->groupBy('section');
    }

    /** Endereço (slug) de cada vídeo no ar, por id, do mais novo para o mais antigo. */
    public function videoSlugs(): Collection
    {
        return Video::published()->latest('id')->pluck('slug', 'id');
    }

    /**
     * Os vídeos pedidos, na ordem da página. A lista pode ser longa: peça só os que vão aparecer.
     *
     * @param  iterable<int, int>  $ids
     */
    public function videos(iterable $ids): Collection
    {
        return Video::published()->whereKey(collect($ids)->all())->with('media')->latest('id')->get()
            ->toBase()->map->summary();
    }

    public function hasVideos(): bool
    {
        return Video::published()->exists();
    }

    /** Links das páginas que têm conteúdo, na ordem de config('site.pages'). */
    public function pages(): Collection
    {
        $filled = [
            'about' => $this->sections()->hasAny(['about', 'luthier']),
            'services' => $this->sections()->has('service'),
            'videos' => $this->hasVideos(),
        ];

        return collect(config('site.pages'))
            ->filter(fn (array $page, string $key) => $filled[$key] ?? false)
            ->map(fn (array $page, string $key) => ['key' => $key, 'title' => $page['title'], 'url' => route("site.{$key}", absolute: false)])
            ->values();
    }

    /** Categorias ativas com as peças que estão no ar, na ordem do admin. As peças vêm resumidas (LIST_COLUMNS). */
    public function categories(): Collection
    {
        return $this->categories ??= $this->loadCategories()
            ->filter(fn (Category $category) => $category->products->isNotEmpty())
            ->values();
    }

    /** Todas as peças no ar, resumidas. */
    public function products(): Collection
    {
        return $this->categories()->flatMap->products;
    }

    /**
     * A lista do acervo, resumida: de uma categoria ou de todas, na ordem pedida.
     *
     * @param  string  $order  'menor' ou 'maior' preço; qualquer outro valor mantém a ordem do admin
     */
    public function listing(?string $category = null, string $order = ''): Collection
    {
        $products = $category ? $this->categories()->firstWhere('slug', $category)->products->toBase() : $this->products();

        if (! in_array($order, ['menor', 'maior'], true)) {
            return $products->values();
        }

        // Peça sem preço vai para o fim nas duas ordens.
        [$priced, $unpriced] = $products->partition(fn (Product $product) => $product->price !== null);

        return $priced->sortBy(fn (Product $product) => (float) $product->price, descending: $order === 'maior')
            ->concat($unpriced)->values();
    }

    /** @return array{all: int, available: int} */
    public function totals(Collection $products): array
    {
        return ['all' => $products->count(), 'available' => $products->reject->isSold()->count()];
    }

    /** Peças completas, com fotos, na ordem dos ids. Ignora as que não estão no ar. */
    public function productsByIds(iterable $ids): Collection
    {
        $published = $this->products()->keyBy('id');

        return $this->load(collect($ids)->map(fn (int|string $id) => $published->get($id))->filter());
    }

    /** Amostra para a página inicial: uma peça de cada categoria por vez, primeiro as que estão à venda. */
    public function showcase(int $limit = 12): Collection
    {
        return $this->load($this->categories()
            ->flatMap(fn (Category $category) => $category->products->toBase()
                ->sortBy(fn (Product $product) => $product->isSold())->values()
                ->map(fn (Product $product, int $position) => compact('product', 'position')))
            ->sortBy([
                fn (array $a, array $b) => $a['product']->isSold() <=> $b['product']->isSold(),
                fn (array $a, array $b) => $a['position'] <=> $b['position'],
            ])
            ->take($limit)->pluck('product'));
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
        return $this->load($this->featuredList($limit));
    }

    /** As últimas que chegaram, sem repetir as que já estão na abertura. */
    public function recent(int $limit = 8): Collection
    {
        return $this->load($this->available()->sortByDesc('created_at')->take($limit)
            ->whereNotIn('id', $this->featuredList()->pluck('id')));
    }

    public function find(string $slug): ?Product
    {
        return $this->load($this->products()->where('slug', $slug))->first();
    }

    /** Peças à venda, primeiro as da mesma categoria e de preço mais próximo. */
    public function related(Product $product, int $limit = 4): Collection
    {
        return $this->load($this->available()
            ->reject(fn (Product $other) => $other->slug === $product->slug)
            ->sortBy([
                fn (Product $a, Product $b) => ($a->category_id !== $product->category_id) <=> ($b->category_id !== $product->category_id),
                fn (Product $a, Product $b) => abs($a->price - $product->price) <=> abs($b->price - $product->price),
            ])
            ->take($limit));
    }

    protected function loadCategories(): Collection
    {
        return Category::where('active', true)
            ->with(['products' => fn ($query) => $query->active()->select(self::LIST_COLUMNS)->orderBy('order')->orderBy('id')])
            ->orderBy('order')
            ->get();
    }

    /** Troca as peças resumidas pelas completas, na mesma ordem. */
    protected function load(Collection $products): Collection
    {
        $loaded = Product::with('media')->whereKey($products->pluck('id')->all())->get()->keyBy('id');

        return $products->toBase()->map(fn (Product $product) => $loaded->get($product->id))->filter()->values();
    }

    private function featuredList(int $limit = 5): Collection
    {
        return $this->available()->where('featured', true)->sortBy('order')->take($limit);
    }

    private function available(): Collection
    {
        return $this->products()->reject(fn (Product $product) => $product->isSold());
    }
}
