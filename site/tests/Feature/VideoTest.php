<?php

namespace Tests\Feature;

use App\Models\Institucional;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VideoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['media-library.disk_name' => 'public']);
        Storage::fake('public');
    }

    public function test_the_owner_posts_a_video_and_it_appears_on_the_site(): void
    {
        $this->actingAs(User::factory()->create())->post(route('video.store'), [
            'title' => 'Troca de cordas', 'description' => 'Na bancada.', 'active' => true,
            'file' => $this->mp4(), 'cover' => UploadedFile::fake()->image('capa.jpg', 90, 160),
        ])->assertSessionHasNoErrors()->assertRedirect(route('video.index'));

        $video = Video::sole();
        $this->assertSame('video', $video->fresh()->section);
        $this->assertSame(0, Institucional::count());
        $this->assertSame([], $video->getFirstMedia(Video::FILE_COLLECTION)->generated_conversions);
        $this->assertTrue($video->getFirstMedia(Video::MEDIA_COLLECTION)->hasGeneratedConversion('sm-webp'));

        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('pages.0.url', '/na-bancada'));
        $this->get(route('site.videos'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Site/Videos')->where('videos.0.slug', 'troca-de-cordas'));
        $this->get(route('site.video', $video))
            ->assertSee('<title inertia>Troca de cordas | '.config('app.name').'</title>', false)
            ->assertSee('<meta name="description" content="Na bancada.">', false)
            ->assertInertia(fn (Assert $page) => $page->component('Site/VideoPlayer'));
        $this->get('/sitemap.xml')->assertSee(route('site.video', $video), false);
    }

    public function test_videos_are_listed_from_the_newest_and_hidden_ones_stay_out(): void
    {
        $first = $this->video();
        $second = $this->video();
        $hidden = $this->video(['active' => false]);
        Video::factory()->create();

        $this->get(route('site.videos'))->assertInertia(fn (Assert $page) => $page
            ->has('videos', 2)->where('videos.0.id', $second->id)->where('videos.1.id', $first->id));
        $this->get(route('site.video', $hidden))->assertRedirect(route('site.videos'));
    }

    public function test_the_pages_bring_the_first_videos_and_the_rest_comes_in_batches(): void
    {
        $ids = collect(range(1, 15))->map(fn () => $this->video()->id)->reverse()->values();
        $hidden = $this->video(['active' => false]);
        $middle = Video::find($ids[7]);

        $this->get(route('site.videos'))->assertInertia(fn (Assert $page) => $page
            ->where('ids', $ids)->has('videos', 12)->where('videos.11.id', $ids[11]));
        $this->get(route('site.video', $middle))->assertInertia(fn (Assert $page) => $page
            ->where('ids', $ids)->has('videos', 5)->where('videos.2.id', $middle->id));

        $this->getJson(route('site.videos.batch', "{$ids[13]},{$ids[12]},{$hidden->id},999999"))
            ->assertOk()->assertJsonCount(2)->assertJsonPath('0.id', $ids[12])->assertJsonPath('1.id', $ids[13]);
        $this->getJson(route('site.videos.batch', $ids->implode(',')))->assertJsonCount(12);
        $this->get('/na-bancada/lote/abc')->assertNotFound();
        $this->assertSame(15, substr_count($this->get('/sitemap.xml')->getContent(), '/na-bancada/'));
    }

    public function test_editing_keeps_the_file_and_replacing_removes_the_old_one(): void
    {
        $video = $this->video();
        $uuid = $video->getFirstMedia(Video::FILE_COLLECTION)->uuid;
        $data = ['title' => 'Outro título', 'active' => true];

        $this->actingAs(User::factory()->create())->post(route('video.update', $video), $data)->assertSessionHasNoErrors();
        $this->assertSame($uuid, $video->fresh()->getFirstMedia(Video::FILE_COLLECTION)->uuid);

        $this->post(route('video.update', $video), [...$data, 'file' => $this->mp4()])->assertSessionHasNoErrors();
        $this->assertNotSame($uuid, $video->fresh()->getMedia(Video::FILE_COLLECTION)->sole()->uuid);
    }

    public function test_only_videos_that_open_on_every_phone_are_accepted(): void
    {
        $this->actingAs(User::factory()->create());
        $send = fn (array $data) => $this->post(route('video.store'), ['title' => 'Vídeo', 'active' => true, ...$data]);

        $send([])->assertSessionHasErrors(['file' => 'Escolha o vídeo.']);
        $send(['file' => UploadedFile::fake()->image('foto.jpg')])->assertSessionHasErrors(['file' => 'Envie o vídeo em MP4 ou MOV.']);
        $send(['file' => $this->mp4('hvc1')])->assertSessionHasErrors('file');
        $this->assertStringContainsString('HEVC', session('errors')->first('file'));

        config(['site.video_max_mb' => 0]);
        $send(['file' => $this->mp4()])->assertSessionHasErrors(['file' => 'O vídeo pode ter no máximo 0 MB.']);
        $this->assertSame(0, Video::count());
    }

    public function test_the_file_is_served_in_parts(): void
    {
        $media = $this->video()->getFirstMedia(Video::FILE_COLLECTION);
        $size = $media->size;

        $this->get(route('file.index', $media->uuid), ['Range' => 'bytes=0-'])
            ->assertStatus(206)
            ->assertHeader('Content-Type', 'video/mp4')
            ->assertHeader('Content-Length', 2 * 1024 * 1024)
            ->assertHeader('Content-Range', 'bytes 0-'.(2 * 1024 * 1024 - 1)."/{$size}");
        $this->get(route('file.index', $media->uuid), ['Range' => 'bytes=100-199'])
            ->assertStatus(206)
            ->assertHeader('Content-Range', "bytes 100-199/{$size}");
    }

    public function test_outside_the_local_disk_nginx_delivers_the_file_without_showing_its_origin(): void
    {
        config(['media-library.disk_name' => 'spaces']);
        Storage::fake('spaces');
        Storage::disk('spaces')->buildTemporaryUrlsUsing(fn (string $path) => "https://spaces.test/{$path}");
        $media = $this->video()->getFirstMedia(Video::FILE_COLLECTION);
        config(['filesystems.disks.spaces.driver' => 's3']);

        // Os cabeçalhos X-* são do Nginx, que não os repassa.
        $this->get(route('file.index', $media->uuid))
            ->assertOk()
            ->assertHeader('X-Accel-Redirect', '/_origem')
            ->assertHeader('X-Origem', 'https://spaces.test/'.$media->getPathRelativeToRoot())
            ->assertHeaderMissing('Location')
            ->assertContent('');
    }

    public function test_about_and_services_open_only_with_content(): void
    {
        $this->get('/sobre')->assertNotFound();
        $this->get('/servicos')->assertNotFound();
        $this->get('/na-bancada')->assertOk();
    }

    public function test_menu_and_sitemap_show_the_pages_with_content(): void
    {
        Institucional::factory()->create(['section' => 'luthier']);
        $service = Institucional::factory()->create();

        $this->get('/sobre')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Site/About')->has('sections.luthier', 1)->missing('sections.service'));
        $this->get('/servicos')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Site/Services')->where('services.0.id', $service->id)
            ->where('pages', [['key' => 'services', 'title' => 'Serviços', 'url' => '/servicos'], ['key' => 'about', 'title' => 'Sobre', 'url' => '/sobre']]));
        $this->get('/sitemap.xml')->assertSee(route('site.about'), false)->assertSee(route('site.services'), false)
            ->assertDontSee(route('site.videos'), false);
    }

    private function video(array $attributes = []): Video
    {
        $video = Video::factory()->create($attributes);
        $video->addMedia($this->mp4())->toMediaCollection(Video::FILE_COLLECTION);

        return $video->fresh();
    }

    /** Só a estrutura de um mp4 com 3 MB: cabeçalho, imagens vazias e o índice, com o codec, no fim. */
    private function mp4(string $codec = 'avc1'): UploadedFile
    {
        $box = fn (string $type, string $content) => pack('N', strlen($content) + 8).$type.$content;

        // Arquivo de verdade, e não o fake do Laravel, para o tipo vir do conteúdo.
        $path = tempnam(sys_get_temp_dir(), 'video');
        file_put_contents($path, $box('ftyp', 'mp42'.pack('N', 0).'mp42isom')
            .$box('mdat', str_repeat("\0", 3 * 1024 * 1024))
            .$box('moov', $box('stsd', $codec)));

        return new UploadedFile($path, 'video.mp4', test: true);
    }
}
