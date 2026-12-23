<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\CatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Páginas além do catálogo, definidas em config('site.pages'). */
class PageController extends Controller
{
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

    public function videos(): Response
    {
        $videos = $this->catalog->videos();

        return $this->page('Site/Videos', 'videos', ['videos' => $videos, 'meta_image' => $videos->first()['cover'] ?? null]);
    }

    /** Abre no vídeo pedido, com os outros em sequência. */
    public function video(string $slug): Response|RedirectResponse
    {
        $videos = $this->catalog->videos();
        $video = $videos->firstWhere('slug', $slug);

        if (! $video) {
            return redirect()->route('site.videos');
        }

        return $this->page('Site/VideoPlayer', 'videos', array_filter([
            'videos' => $videos,
            'meta_title' => $video['title'],
            'meta_description' => Str::limit((string) $video['description'], 160),
            'meta_image' => $video['cover'],
        ]));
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
