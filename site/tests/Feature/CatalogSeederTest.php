<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Institucional;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\CatalogService;
use App\Services\DemoCatalogService;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class CatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Sem gerar os tamanhos das fotos, que é a parte lenta.
        config(['media-library.queue_connection_name' => 'database']);
        Queue::fake();
        Storage::fake('public');
    }

    public function test_it_registers_the_same_catalog_the_demo_shows(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(CatalogSeeder::class);

        $demo = new DemoCatalogService;
        $site = new CatalogService;

        $this->assertCount(34, $site->products());
        $this->assertSame(5, Category::count());
        foreach (['products', 'featured', 'recent'] as $list) {
            $this->assertEqualsCanonicalizing($demo->{$list}()->pluck('slug')->all(), $site->{$list}()->pluck('slug')->all(), $list);
        }
        $this->assertSame($demo->products()->filter->isSold()->pluck('slug')->all(), $site->products()->filter->isSold()->pluck('slug')->all());
        $this->assertSame($demo->products()->sum(fn ($product) => count($product->media)), Media::where('model_type', (new Product)->getMorphClass())->count());
        $this->assertSame('5567981380428', SiteSetting::sole()->whatsapp);
        $this->assertCount(1, $site->sections()['luthier']->sole()->media);
        $this->assertSame(['Regulagem', 'Revisão completa', 'Colagem de cavalete', 'Limpeza com hidratação'], $site->sections()['service']->pluck('title')->all());
        $this->assertFileExists(public_path('images/catalogo/1100/yamaha-trbx505.jpg'));
    }

    public function test_running_again_keeps_what_the_owner_changed(): void
    {
        $this->seed(CatalogSeeder::class);
        $photos = Media::count();
        Product::where('slug', 'yamaha-trbx505')->sole()->update(['price' => 1]);
        Product::where('slug', 'strinberg-lps230')->sole()->delete();
        SiteSetting::sole()->update(['whatsapp' => '5567999999999']);

        $this->seed(CatalogSeeder::class);

        $this->assertSame(34, Product::withTrashed()->count());
        $this->assertSame(33, Product::count());
        $this->assertSame(5, Category::count());
        $this->assertSame($photos, Media::count());
        $this->assertSame(6, Institucional::count());
        $this->assertSame('1.00', Product::where('slug', 'yamaha-trbx505')->sole()->price);
        $this->assertSame('5567999999999', SiteSetting::sole()->whatsapp);
    }

    public function test_the_panel_uses_the_configured_item_name(): void
    {
        config(['site.item' => ['singular' => 'quadro', 'plural' => 'quadros']]);

        $this->actingAs(User::factory()->create())->get(route('product.index'))
            ->assertInertia(fn (Assert $page) => $page->where('itemName.plural', 'quadros'));
    }
}
