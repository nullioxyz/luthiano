<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MigrateMediaDiskTest extends TestCase
{
    use RefreshDatabase;

    public function test_photos_are_copied_to_the_bucket_and_the_source_is_kept(): void
    {
        Storage::fake('public');
        Storage::fake('spaces');
        config(['media-library.prefix' => 'oficina']);

        $photo = Product::factory()->create()
            ->addMedia(UploadedFile::fake()->image('peca.jpg', 900, 900))
            ->toMediaCollection(Product::MEDIA_COLLECTION, 'public');
        $files = Storage::disk('public')->allFiles("oficina/{$photo->id}");

        $this->artisan('media:migrate-disk', ['--from' => 'public'])->assertSuccessful();

        $this->assertSame('spaces', $photo->refresh()->disk);
        $this->assertSame('spaces', $photo->conversions_disk);
        $this->assertGreaterThan(1, count($files));
        Storage::disk('spaces')->assertExists($files);
        Storage::disk('public')->assertExists($files);
    }
}
