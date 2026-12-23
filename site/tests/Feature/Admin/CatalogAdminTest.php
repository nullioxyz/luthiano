<?php

namespace Tests\Feature\Admin;

use App\Jobs\UploadMediaJob;
use App\Models\Category;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_requires_login(): void
    {
        foreach (['product.index', 'category.index', 'institucional.index', 'site.setting.edit'] as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }
    }

    public function test_every_admin_screen_opens(): void
    {
        $product = Product::factory()->create();
        $urls = [
            route('product.index'), route('product.create'), route('product.edit', $product),
            route('category.index'), route('category.create'), route('category.edit', $product->category),
            route('site.setting.edit'), route('dashboard'), route('analytics.index'), route('meta-deliveries.index'),
        ];

        $this->actingAs(User::factory()->superAdmin()->create());

        foreach ($urls as $url) {
            $this->get($url)->assertOk()->assertSee('noindex,nofollow', false);
        }
    }

    public function test_product_is_created_with_specs_badges_and_photos(): void
    {
        Queue::fake();
        Storage::fake('public');

        $this->actingAs(User::factory()->create())
            ->post(route('product.store'), $this->payload([
                'specs' => [['label' => 'Corpo', 'value' => 'Alder'], ['label' => '', 'value' => '']],
                'badges' => ['Com case'],
                'files' => [UploadedFile::fake()->image('frente.jpg')],
            ]))
            ->assertRedirect(route('product.index'))
            ->assertSessionHasNoErrors();

        $product = Product::sole();
        $this->assertSame('fender-telecaster', $product->slug);
        $this->assertEquals([['label' => 'Corpo', 'value' => 'Alder']], $product->specs);
        $this->assertSame(['Com case'], $product->badges);
        $this->assertFalse($product->isSold());
        Queue::assertPushed(UploadMediaJob::class, 1);
    }

    public function test_product_can_be_sold_edited_and_put_back_on_sale(): void
    {
        $product = Product::factory()->create(['specs' => [['label' => 'Corpo', 'value' => 'Alder']], 'badges' => ['Vintage']]);
        $slug = $product->slug;
        $save = fn (array $data) => $this->post(route('product.update', $slug), $this->payload($data))->assertSessionHasNoErrors();
        $this->actingAs(User::factory()->create());

        $this->travelTo('2026-12-01 10:00:00');
        $save(['sold' => true]);
        $this->travelTo('2026-12-10 10:00:00');
        $save(['sold' => true, 'title' => 'Outro nome']);

        $product->refresh();
        $this->assertSame('2026-12-01', $product->sold_at->toDateString());
        $this->assertSame($slug, $product->slug);
        $this->assertSame([], $product->specs);
        $this->assertSame([], $product->badges);

        $save(['sold' => false]);
        $this->assertNull($product->fresh()->sold_at);
    }

    public function test_product_validates_required_fields(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('product.store'), $this->payload([
                'title' => '',
                'category_id' => 999,
                'specs' => [['label' => 'Corpo', 'value' => '']],
            ]))
            ->assertSessionHasErrors(['title', 'category_id', 'specs.0.value']);
    }

    public function test_products_are_sorted_and_deleted(): void
    {
        [$first, $second] = Product::factory()->count(2)->create()->all();
        $this->actingAs(User::factory()->create());

        $this->postJson(route('product.sort'), ['order' => [['id' => $second->id], ['id' => $first->id]]])->assertNoContent();
        $this->assertSame([$second->id, $first->id], Product::orderBy('order')->pluck('id')->all());

        $this->delete(route('product.delete', $first))->assertRedirect(route('product.index'));
        $this->assertSoftDeleted($first);
    }

    public function test_photo_of_another_product_cannot_be_removed(): void
    {
        config(['media-library.disk_name' => 'spaces']);
        Storage::fake('spaces');
        [$owner, $other] = Product::factory()->count(2)->create()->all();
        $photo = $owner->addMedia(UploadedFile::fake()->image('a.jpg'))->toMediaCollection(Product::MEDIA_COLLECTION);
        $this->actingAs(User::factory()->create());

        $this->deleteJson(route('product.removeFile', [$photo->id, $other]))->assertNotFound();
        $this->deleteJson(route('product.removeFile', [$photo->id, $owner]))->assertNoContent();
        $this->assertModelMissing($photo);
    }

    public function test_photos_are_uploaded_shown_sorted_and_removed_on_the_local_disk(): void
    {
        config(['media-library.disk_name' => 'public', 'media-library.queue_connection_name' => 'sync']);
        Storage::fake('public');
        $product = Product::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->post(route('product.update', $product), $this->payload([
            'files' => [UploadedFile::fake()->image('a.jpg', 900, 1200), UploadedFile::fake()->image('b.jpg', 900, 1200)],
        ]))->assertSessionHasNoErrors();

        [$first, $second] = $product->getMedia(Product::MEDIA_COLLECTION)->all();
        $this->assertSame('public', $first->disk);
        $this->assertSame([], Storage::disk('public')->allDirectories('temp_uploads'));
        $this->get(route('file.index', ['uuid' => $first->uuid, 'size' => 'sm']))->assertOk();

        $this->postJson(route('media.sort'), ['order' => [
            ['id' => $second->id, 'order_column' => 1],
            ['id' => $first->id, 'order_column' => 2],
        ]])->assertNoContent();
        $this->assertSame(
            [$second->id, $first->id],
            $product->fresh()->load('media')->media->pluck('id')->all(),
        );
        $this->postJson(route('media.sort'), ['order' => [['id' => 'x']]])->assertUnprocessable();

        $path = $first->getPathRelativeToRoot();
        $this->deleteJson(route('product.removeFile', [$first->id, $product]))->assertNoContent();
        Storage::disk('public')->assertMissing($path);
    }

    public function test_category_is_saved_and_kept_while_it_has_products(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post(route('category.store'), ['title' => 'Violões & cia', 'active' => true, 'order' => 3])
            ->assertRedirect(route('category.index'));

        $category = Category::sole();
        $product = Product::factory()->for($category)->create();

        $this->delete(route('category.delete', $category))->assertSessionHas('warning');
        $this->assertNotSoftDeleted($category);

        $product->delete();
        $this->delete(route('category.delete', $category))->assertSessionHas('success');
        $this->assertSoftDeleted($category);
    }

    public function test_settings_keep_a_single_row_and_clean_contact_fields(): void
    {
        $this->actingAs(User::factory()->create());
        $data = ['max_installments' => 10, 'interest_free' => true];

        $this->post(route('site.setting.update'), $data + ['hero_title' => 'Primeiro']);
        $this->post(route('site.setting.update'), $data + [
            'hero_title' => 'Segundo',
            'whatsapp' => '+55 (67) 99999-9999',
            'instagram' => 'https://www.instagram.com/perfil.teste/',
        ])->assertSessionHasNoErrors();

        $setting = SiteSetting::sole();
        $this->assertSame('Segundo', $setting->hero_title);
        $this->assertSame('5567999999999', $setting->whatsapp);
        $this->assertSame('perfil.teste', $setting->instagram);
    }

    private function payload(array $data = []): array
    {
        return [
            'category_id' => Category::factory()->create()->id,
            'title' => 'Telecaster',
            'brand' => 'Fender',
            'price' => '1500.50',
            'active' => true,
            'featured' => false,
            'sold' => false,
            ...$data,
        ];
    }
}
