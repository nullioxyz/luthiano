<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InstitucionalRequest;
use App\Models\Institucional;
use App\Repositories\Institucional\InstitucionalRepository;
use App\Strategies\Files\MediaUploadStrategy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class InstitucionalController extends Controller
{
    public function __construct(
        private readonly InstitucionalRepository $institucionalRepo,
        private readonly MediaUploadStrategy $mediaUploadStrategy,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Institucional/Index', [
            'institucionals' => $this->institucionalRepo
                ->orderBy('section', 'asc')
                ->orderBy('order', 'asc')
                ->paginate(20),
            'sections' => Institucional::SECTIONS,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Institucional/Create', ['sections' => Institucional::SECTIONS]);
    }

    public function store(InstitucionalRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $institucional = $this->institucionalRepo->create(Arr::except($data, 'files'));
        $this->mediaUploadStrategy->uploadAsync($data['files'] ?? [], $institucional, Institucional::MEDIA_COLLECTION);

        return redirect()->route('institucional.index')->with('success', 'Conteúdo salvo.');
    }

    public function edit(Institucional $institucional): Response
    {
        return Inertia::render('Institucional/Edit', [
            'institucional' => $institucional->load('media'),
            'sections' => Institucional::SECTIONS,
        ]);
    }

    public function update(InstitucionalRequest $request, Institucional $institucional): RedirectResponse
    {
        $data = $request->validated();
        $this->institucionalRepo->update($institucional->id, Arr::except($data, 'files'));
        $this->mediaUploadStrategy->uploadAsync($data['files'] ?? [], $institucional, Institucional::MEDIA_COLLECTION);

        return redirect()->route('institucional.index')->with('success', 'Conteúdo salvo.');
    }

    public function destroy(Institucional $institucional): RedirectResponse
    {
        $this->institucionalRepo->destroy($institucional->id);

        return redirect()->route('institucional.index')->with('success', 'Conteúdo excluído.');
    }

    public function destroyFile(int $fileId, Institucional $institucional): HttpResponse
    {
        $media = $this->mediaUploadStrategy->getMediaById($fileId, $institucional);
        abort_unless($media, 404);

        $this->mediaUploadStrategy->delete($media);

        return response()->noContent();
    }
}
