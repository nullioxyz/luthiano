<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\CatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Páginas além do catálogo, definidas em config('site.pages'). */
class PageController extends Controller
{
    private const VIDEO_BATCH = 12;

    public function __construct(private readonly CatalogService $catalog) {}

    public function about(): Response
    {
        $sections = $this->catalog->sections()->only(['about', 'luthier']);
        abort_if($sections->isEmpty(), 404);

        return $this->page('Site/About', 'about', [
            'sections' => $sections,
            'meta_image' => $sections->flatten(1)->pluck('media')->flatten(1)->first(),
        ]);
    }

    public function services(): Response
    {
        $services = $this->catalog->sections()->get('service');
        abort_if(! $services, 404);

        return $this->page('Site/Services', 'services', ['services' => $services]);
    }

    /** As páginas de vídeo recebem todos os ids e só uma parte dos vídeos; o resto vem por videoBatch(). */
    public function videos(): Response
    {
        $ids = $this->catalog->videoSlugs()->keys();
        $videos = $this->catalog->videos($ids->take(self::VIDEO_BATCH));

        return $this->page('Site/Videos', 'videos', [
            'ids' => $ids,
            'videos' => $videos,
            'meta_image' => $videos->first()['cover'] ?? null,
        ]);
    }

    /** Abre no vídeo pedido, com os vizinhos já carregados. */
    public function video(string $slug): Response|RedirectResponse
    {
        $slugs = $this->catalog->videoSlugs();
        $id = $slugs->search($slug);

        if (! $id) {
            return redirect()->route('site.videos');
        }

        $ids = $slugs->keys();
        $videos = $this->catalog->videos($ids->slice(max(0, $ids->search($id) - 2), 5));
        $video = $videos->firstWhere('id', $id);

        return $this->page('Site/VideoPlayer', 'videos', array_filter([
            'ids' => $ids,
            'videos' => $videos,
            'meta_title' => $video['title'],
            'meta_description' => Str::limit((string) $video['description'], 160),
            'meta_image' => $video['cover'],
        ]));
    }

    public function videoBatch(string $ids): JsonResponse
    {
        return response()->json($this->catalog->videos(collect(explode(',', $ids))->take(self::VIDEO_BATCH)));
    }

    private function page(string $component, string $key, array $props): Response
    {
        return Inertia::render($component, [
            ...$this->catalog->layout(),
            'meta_title' => config("site.pages.{$key}.title"),
            'meta_description' => config("site.pages.{$key}.description"),
            ...$props,
        ]);
    }
}
