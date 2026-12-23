<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Services\DemoCatalogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_open_with_an_empty_database(): void
    {
        $this->get('/')->assertOk();
        $this->get('/acervo')->assertOk();
        $this->get('/sitemap.xml')->assertOk();
    }

    public function test_home_opens_with_the_featured_products_still_for_sale(): void
    {
        SiteSetting::factory()->create(['hero_title' => 'Escolhidos a dedo']);
        $second = Product::factory()->featured()->create(['order' => 2]);
        $first = Product::factory()->featured()->create(['order' => 1]);
        Product::factory()->featured()->sold()->create(['order' => 0]);
        Product::factory()->featured()->inactive()->create();
        $common = Product::factory()->create();

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->component('Site/Home')
            ->where('site.hero_title', 'Escolhidos a dedo')
            ->has('featured', 2)
            ->where('featured.0.id', $first->id)
            ->where('featured.1.id', $second->id)
            ->has('recent', 1)
            ->where('recent.0.id', $common->id)
            ->has('products', 4)
            ->where('totals', ['all' => 4, 'available' => 3]));
    }

    public function test_home_opening_has_at_most_five_products(): void
    {
        Product::factory()->featured()->count(6)->create();

        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('featured', 5)->has('recent', 1));
    }

    public function test_catalog_keeps_sold_products_and_hides_inactive_ones(): void
    {
        $category = Category::factory()->create();
        Product::factory()->for($category)->sold()->create();
        Product::factory()->for($category)->create();
        Product::factory()->for($category)->inactive()->create();
        Category::factory()->create();

        $this->get('/acervo')->assertInertia(fn (Assert $page) => $page
            ->component('Site/Catalog')
            ->has('navigation', 1)
            ->has('products', 2)
            ->where('totals', ['all' => 2, 'available' => 1]));
    }

    public function test_catalog_brings_the_first_products_and_the_rest_comes_in_batches(): void
    {
        $category = Category::factory()->create(['order' => 1]);
        $ids = Product::factory()->for($category)->count(15)->sequence(fn ($sequence) => ['order' => $sequence->index])->create()->pluck('id');
        $other = Product::factory()->for(Category::factory()->create(['order' => 2]))->create();
        $hidden = Product::factory()->for($category)->inactive()->create();

        $this->get('/acervo')->assertInertia(fn (Assert $page) => $page
            ->where('ids', [...$ids, $other->id])->has('products', 12)->where('products.11.id', $ids[11])->has('products.0.media'));
        $this->get("/acervo?categoria={$category->slug}")->assertInertia(fn (Assert $page) => $page
            ->where('ids', $ids)->where('category.slug', $category->slug));

        $this->getJson(route('site.catalog.batch', "{$ids[13]},{$other->id},{$hidden->id},999999"))
            ->assertOk()->assertJsonCount(2)->assertJsonPath('0.id', $ids[13]);
        $this->getJson(route('site.catalog.batch', $ids->implode(',')))->assertJsonCount(12);
        $this->get('/acervo/lote/abc')->assertNotFound();
    }

    public function test_catalog_sorts_the_whole_list_by_price(): void
    {
        [$middle, $unpriced, $cheap, $expensive] = collect([900, null, 80, 10000])
            ->map(fn (?int $price) => Product::factory()->create(['price' => $price])->id);

        foreach (['menor' => [$cheap, $middle, $expensive, $unpriced], 'maior' => [$expensive, $middle, $cheap, $unpriced]] as $order => $ids) {
            $this->get("/acervo?ordem={$order}")->assertInertia(fn (Assert $page) => $page
                ->where('order', $order)->where('ids', $ids)->where('products.0.id', $ids[0]));
        }
        $this->get('/acervo?ordem=xyz&categoria=nao-existe')->assertInertia(fn (Assert $page) => $page
            ->where('order', '')->where('category', null)->has('ids', 4));
    }

    public function test_home_shows_a_sample_of_every_category(): void
    {
        $large = Category::factory()->create(['order' => 1]);
        Product::factory()->for($large)->count(14)->create();
        $sold = Product::factory()->for($large)->sold()->create(['order' => 0]);
        $small = Product::factory()->for(Category::factory()->create(['order' => 2]))->create();

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('products', 12)
            ->where('products.1.id', $small->id)
            ->where('products', fn ($products) => ! $products->contains('id', $sold->id))
            ->where('totals.all', 16));
    }

    public function test_product_page_has_its_own_seo_tags(): void
    {
        $product = Product::factory()->create(['brand' => 'Fender', 'title' => 'Telecaster', 'description' => 'Timbre de vidro.']);

        $this->get(route('site.product', $product))
            ->assertOk()
            ->assertSee('<html lang="pt-BR">', false)
            ->assertSee('<title inertia>Fender Telecaster | '.config('app.name').'</title>', false)
            ->assertSee('<meta name="description" content="Timbre de vidro.">', false)
            ->assertSee('<link rel="canonical" href="'.route('site.product', $product).'">', false)
            ->assertSee('index,follow', false)
            ->assertDontSee('noindex', false);
    }

    public function test_inactive_product_and_removed_pages_are_not_found(): void
    {
        $this->get(route('site.product', Product::factory()->inactive()->create()))
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->component('Site/ProductNotFound'));

        foreach (['/en', '/pt/contact', '/pt/portfolio'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_unknown_address_shows_the_site_404_page(): void
    {
        Product::factory()->create();

        $this->get('/nao-existe')->assertNotFound()
            ->assertSee('Página não encontrada', false)
            ->assertInertia(fn (Assert $page) => $page->component('Site/NotFound')->has('navigation', 1)->has('itemName'));
        $this->get('/sobre')->assertNotFound()->assertInertia(fn (Assert $page) => $page->component('Site/NotFound'));
        $this->getJson('/nao-existe')->assertNotFound()->assertJsonStructure(['message']);
        $this->get('/gestao/nao-existe')->assertNotFound()->assertDontSee('data-page', false);
    }

    public function test_robots_points_to_the_full_sitemap_address(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.route('sitemap.xml'), false);
    }

    public function test_sitemap_lists_only_public_pages(): void
    {
        $active = Product::factory()->create();
        $inactive = Product::factory()->inactive()->create();

        $this->get('/sitemap.xml')
            ->assertSee(route('site.product', $active), false)
            ->assertSee(route('site.catalog'), false)
            ->assertDontSee($inactive->slug, false)
            ->assertDontSee('gestao', false);
    }

    public function test_related_products_prefer_the_same_category_and_a_close_price(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create(['price' => 1000]);
        $far = Product::factory()->for($category)->create(['price' => 9000]);
        $near = Product::factory()->for($category)->create(['price' => 1200]);
        $other = Product::factory()->create(['price' => 1000]);
        Product::factory()->for($category)->sold()->create(['price' => 1000]);

        $this->get(route('site.product', $product))->assertInertia(fn (Assert $page) => $page
            ->where('related.0.id', $near->id)
            ->where('related.1.id', $far->id)
            ->where('related.2.id', $other->id)
            ->where('product.category.slug', $category->slug)
            ->missing('product.category.products')
            ->has('related', 3));
    }

    public function test_demo_mode_shows_the_fixed_catalog_without_touching_the_database(): void
    {
        config(['catalog.demo' => true]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('featured', 5)
            ->where('featured.0.slug', 'strinberg-sgs210t-thinline')
            ->has('navigation', 5)
            ->has('recent', 5)
            ->where('site.max_installments', 10));

        $this->get('/acervo/yamaha-trbx505')->assertOk()
            ->assertSee('/images/catalogo/800/yamaha-trbx505.jpg', false)
            ->assertInertia(fn (Assert $page) => $page->has('product.media', 2)->has('related', 4));

        $this->get('/acervo/nao-existe')->assertNotFound();
        $this->assertSame(38, substr_count($this->get('/sitemap.xml')->getContent(), '<url>'));
        $this->assertDatabaseCount('product', 0);
    }

    public function test_every_photo_of_the_fixed_catalog_exists(): void
    {
        $products = (new DemoCatalogService)->products();

        $this->assertCount(34, $products);
        foreach ($products->flatMap->media->flatMap(fn (array $photo) => $photo['sources']) as $url) {
            $this->assertFileExists(public_path($url));
        }
    }
}
