<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VideoRequest;
use App\Models\Video;
use App\Repositories\Video\VideoRepository;
use App\Services\VideoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class VideoController extends Controller
{
    public function __construct(
        private readonly VideoRepository $videoRepo,
        private readonly VideoService $files,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Video/Index', [
            'videos' => $this->videoRepo
                ->with(['media'])
                ->orderBy('id', 'desc')
                ->paginate(20)
                ->through(fn (Video $video) => $video->summary()),
            'title' => config('site.pages.videos.title'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Video/Create', ['maxMb' => config('site.video_max_mb')]);
    }

    public function store(VideoRequest $request): RedirectResponse
    {
        $this->save($request, fn (array $data) => $this->videoRepo->create($data));

        return redirect()->route('video.index')->with('success', 'Vídeo salvo.');
    }

    public function edit(Video $video): Response
    {
        return Inertia::render('Video/Edit', ['video' => $video->summary(), 'maxMb' => config('site.video_max_mb')]);
    }

    public function update(VideoRequest $request, Video $video): RedirectResponse
    {
        $this->save($request, function (array $data) use ($video) {
            $this->videoRepo->update($video->id, $data);

            return $video;
        });

        return redirect()->route('video.index')->with('success', 'Vídeo salvo.');
    }

    public function destroy(Video $video): RedirectResponse
    {
        $this->videoRepo->destroy($video->id);

        return redirect()->route('video.index')->with('success', 'Vídeo excluído.');
    }

    /** Se o arquivo não puder ser guardado, o cadastro também não fica. */
    private function save(VideoRequest $request, callable $persist): void
    {
        DB::transaction(function () use ($request, $persist) {
            $video = $persist(Arr::except($request->validated(), ['file', 'cover']));
            $this->files->attach($video, $request->file('file'), $request->file('cover'));
        });
    }
}
