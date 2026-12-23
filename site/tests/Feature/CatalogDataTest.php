<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Institucional;
use App\Models\Product;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_specs_and_badges_keep_their_order(): void
    {
        $specs = [
            ['label' => 'Tampo', 'value' => 'Maple'],
            ['label' => 'Corpo', 'value' => 'Alder'],
        ];

        $product = Product::factory()->create(['specs' => $specs, 'badges' => ['Vintage', 'Com case']])->fresh();

        $this->assertEquals(['Tampo', 'Corpo'], array_column($product->specs, 'label'));
        $this->assertEquals(['Maple', 'Alder'], array_column($product->specs, 'value'));
        $this->assertSame(['Vintage', 'Com case'], $product->badges);
    }

    public function test_sold_product_stays_in_the_catalog(): void
    {
        $sold = Product::factory()->sold()->create();
        $available = Product::factory()->create();
        Product::factory()->inactive()->create();

        $this->assertTrue($sold->isSold());
        $this->assertEqualsCanonicalizing([$sold->id, $available->id], Product::active()->pluck('id')->all());
        $this->assertSame([$available->id], Product::active()->available()->pluck('id')->all());
    }

    public function test_featured_is_independent_from_sold_and_active(): void
    {
        $featured = Product::factory()->featured()->create();
        Product::factory()->featured()->inactive()->create();
        Product::factory()->create();

        $this->assertSame([$featured->id], Product::active()->featured()->pluck('id')->all());
        $this->assertTrue(Product::factory()->featured()->sold()->create()->fresh()->featured);
    }

    public function test_slug_is_unique_and_survives_a_rename(): void
    {
        $first = Product::factory()->create(['brand' => 'Fender', 'title' => 'Telecaster']);
        $first->delete();
        $second = Product::factory()->create(['brand' => 'Fender', 'title' => 'Telecaster']);

        $this->assertSame('fender-telecaster', $first->slug);
        $this->assertNotSame($first->slug, $second->slug);

        $slug = $second->slug;
        $second->update(['title' => 'Stratocaster']);
        $this->assertSame($slug, $second->fresh()->slug);
    }

    public function test_payment_terms_fall_back_to_the_site_defaults(): void
    {
        $settings = SiteSetting::factory()->create()->fresh();

        $this->assertSame(
            ['installments' => 10, 'interest_free' => true, 'note' => 'Condição especial no PIX'],
            Product::factory()->create()->paymentTerms($settings)
        );
        $this->assertSame(
            ['installments' => 3, 'interest_free' => true, 'note' => 'Só à vista'],
            Product::factory()->create(['max_installments' => 3, 'payment_note' => 'Só à vista'])->paymentTerms($settings)
        );
    }

    public function test_category_lists_its_products(): void
    {
        $category = Category::factory()->create(['title' => 'Baixos']);
        $product = Product::factory()->for($category)->create();
        Product::factory()->create();

        $this->assertSame([$product->id], $category->products()->pluck('id')->all());
    }

    public function test_institucional_serves_about_services_and_luthier(): void
    {
        $about = Institucional::create(['section' => Institucional::SECTION_ABOUT, 'title' => 'Sobre', 'description' => 'Texto']);
        $second = Institucional::create(['section' => Institucional::SECTION_SERVICE, 'title' => 'Regulagem', 'order' => 2]);
        $first = Institucional::create(['section' => Institucional::SECTION_SERVICE, 'title' => 'Elétrica', 'order' => 1]);
        Institucional::create(['section' => Institucional::SECTION_SERVICE, 'title' => 'Oculto', 'active' => false]);
        $luthier = Institucional::create([
            'section' => Institucional::SECTION_LUTHIER,
            'title' => 'Quem escolhe as peças',
            'description' => 'Quem é',
            'description_secondary' => 'O critério',
        ]);

        $this->assertSame($about->id, Institucional::section(Institucional::SECTION_ABOUT)->sole()->id);
        $this->assertSame(
            [$first->id, $second->id],
            Institucional::section(Institucional::SECTION_SERVICE)->pluck('id')->all()
        );
        $this->assertSame('O critério', $luthier->fresh()->description_secondary);
    }

    public function test_product_and_institucional_store_photos_on_spaces(): void
    {
        config(['media-library.disk_name' => 'spaces']);
        Storage::fake('spaces');

        $product = Product::factory()->create();
        $about = Institucional::create(['section' => Institucional::SECTION_ABOUT, 'title' => 'Sobre']);

        foreach ([$product, $about] as $model) {
            foreach (['a.jpg', 'b.jpg'] as $name) {
                $model->addMedia(UploadedFile::fake()->image($name, 40, 60))
                    ->toMediaCollection($model::MEDIA_COLLECTION);
            }

            $media = $model->fresh()->getMedia($model::MEDIA_COLLECTION);
            $this->assertCount(2, $media);
            $this->assertSame('spaces', $media->first()->disk);
            $this->assertTrue($media->first()->hasGeneratedConversion('sm-webp'));
        }
    }
}
