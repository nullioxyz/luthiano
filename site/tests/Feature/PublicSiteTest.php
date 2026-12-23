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
            ->has('categories', 4));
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
            ->has('categories', 1)
            ->has('categories.0.products', 2));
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
