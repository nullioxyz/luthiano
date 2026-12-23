<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Institucional;
use App\Models\Product;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\HasMedia;

/**
 * Dados iniciais do site: grava no banco as categorias, peças, fotos, textos e configurações de
 * database/data/catalog.php. Roda com `migrate --seed` ou sozinho:
 *
 *     php artisan db:seed --class=CatalogSeeder
 *
 * Pode rodar de novo sem risco: só entra o que falta. O que já existe, mesmo excluído pelo
 * painel, não é alterado nem recriado.
 */
class CatalogSeeder extends Seeder
{
    /** Tem <slug>.jpg em 1100 e, nas peças com `detail`, também em detalhes. */
    private const PHOTOS = 'images/catalogo';

    public function run(): void
    {
        $data = require database_path('data/catalog.php');

        if (! SiteSetting::query()->exists()) {
            SiteSetting::create($data['settings']);
        }

        // Por seção: se já houver um serviço cadastrado, por exemplo, nenhum outro entra.
        foreach (collect($data['institucional'])->groupBy('section') as $section => $items) {
            if (! Institucional::withTrashed()->where('section', $section)->exists()) {
                DB::transaction(fn () => $items->each(fn (array $item, int $index) => $this->createInstitucional($item, $index + 1)));
            }
        }

        $created = 0;
        $order = (int) Product::withTrashed()->max('order');

        foreach ($data['categories'] as $position => $row) {
            foreach ($row['products'] as $item) {
                if (Product::withTrashed()->where('slug', $item['slug'])->exists()) {
                    continue;
                }

                // Peça e fotos juntas: se uma foto falhar, a peça não fica pela metade.
                DB::transaction(fn () => $this->createProduct($item, $row['title'], $position + 1, ++$order));
                $created++;
            }
        }

        $this->command?->info("{$created} peças novas no catálogo.");
    }

    private function createInstitucional(array $item, int $order): void
    {
        $institucional = Institucional::create([...Arr::except($item, 'photo'), 'order' => $order, 'active' => true]);

        if (isset($item['photo'])) {
            $this->addPhoto($institucional, "1100/{$item['photo']}");
        }
    }

    private function createProduct(array $item, string $categoryTitle, int $categoryOrder, int $order): void
    {
        $category = Category::firstOrCreate(['title' => $categoryTitle], ['order' => $categoryOrder, 'active' => true]);

        $product = new Product(Arr::except($item, ['slug', 'sold', 'recent', 'detail']));
        $product->forceFill([
            'category_id' => $category->id,
            'order' => $order,
            'active' => true,
            'sold_at' => ($item['sold'] ?? false) ? now() : null,
            // A faixa "Chegaram agora" ordena pela data de cadastro.
            'created_at' => ($item['recent'] ?? false) ? now() : now()->subDay(),
        ])->save();

        // Ao criar, o endereço é gerado pelo título; aqui vale o do arquivo, que identifica a peça.
        $product->update(['slug' => $item['slug']]);

        $this->addPhoto($product, "1100/{$item['slug']}");

        if ($item['detail'] ?? false) {
            $this->addPhoto($product, "detalhes/{$item['slug']}");
        }
    }

    private function addPhoto(HasMedia $model, string $photo): void
    {
        $model->addMedia(public_path(self::PHOTOS."/{$photo}.jpg"))
            ->preservingOriginal()
            ->toMediaCollection($model::MEDIA_COLLECTION);
    }
}
