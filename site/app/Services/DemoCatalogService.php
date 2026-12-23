<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Institucional;
use App\Models\Product;
use App\Models\SiteSetting;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Provisório: devolve o conteúdo de database/data/catalog.php nos mesmos models que o banco
 * devolveria, sem gravar nada. Para ligar o site ao banco, basta CATALOG_DEMO=false.
 */
class DemoCatalogService extends CatalogService
{
    private array $data;

    public function __construct()
    {
        $this->data = require database_path('data/catalog.php');
    }

    public function settings(): SiteSetting
    {
        return new SiteSetting($this->data['settings']);
    }

    public function sections(string $section): Collection
    {
        if ($section !== Institucional::SECTION_LUTHIER) {
            return collect();
        }

        $luthier = new Institucional(['section' => $section, ...Arr::except($this->data['luthier'], 'photo')]);

        return collect([$luthier->setRelation('media', collect([$this->photo($this->data['luthier']['photo'])]))]);
    }

    protected function loadCategories(): Collection
    {
        $order = 0;

        return collect($this->data['categories'])->map(function (array $row, int $index) use (&$order) {
            $category = (new Category)->forceFill([
                'id' => $index + 1,
                'title' => $row['title'],
                'slug' => Str::slug($row['title']),
            ]);

            return $category->setRelation('products', collect($row['products'])
                ->map(function (array $item) use ($category, &$order) {
                    return $this->product($item, $category, ++$order);
                }));
        });
    }

    private function product(array $item, Category $category, int $order): Product
    {
        $photos = [$this->photo($item['slug'])];

        if ($item['detail'] ?? false) {
            $photos[] = $this->photo($item['slug'], detail: true);
        }

        return (new Product)->forceFill([
            ...Arr::except($item, ['sold', 'recent', 'detail']),
            'id' => $order,
            'order' => $order,
            'category_id' => $category->id,
            'active' => true,
            'featured' => $item['featured'] ?? false,
            'sold_at' => ($item['sold'] ?? false) ? now() : null,
            'created_at' => ($item['recent'] ?? false) ? now() : now()->subYear(),
        ])->setRelation('media', collect($photos));
    }

    /** Mesmo papel de um item da media-library, mas com endereços prontos (largura => URL). */
    private function photo(string $name, bool $detail = false): array
    {
        $url = fn (string $folder) => "/images/catalogo/{$folder}/{$name}.jpg";

        return [
            'uuid' => $detail ? "{$name}-detalhe" : $name,
            'sources' => $detail
                ? [800 => $url('detalhes')]
                : [420 => $url('420'), 800 => $url('800'), 1100 => $url('1100')],
        ];
    }
}
