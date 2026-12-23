<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InstitucionalRequest;
use App\Models\Institucional;
use App\Repositories\Institucional\InstitucionalRepository;
use App\Services\PhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class InstitucionalController extends Controller
{
    public function __construct(
        private readonly InstitucionalRepository $institucionalRepo,
        private readonly PhotoService $photos,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Institucional/Index', [
            'institucionals' => $this->institucionalRepo
                ->orderBy('section', 'asc')
                ->orderBy('order', 'asc')
                ->paginate(20),
            'sections' => config('site.sections'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Institucional/Create', ['sections' => config('site.sections')]);
    }

    public function store(InstitucionalRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $institucional = $this->institucionalRepo->create(Arr::except($data, 'files'));
        $this->photos->add($institucional, $data['files'] ?? []);

        return redirect()->route('institucional.index')->with('success', 'Conteúdo salvo.');
    }

    public function edit(Institucional $institucional): Response
    {
        return Inertia::render('Institucional/Edit', [
            'institucional' => $institucional->load('media'),
            'sections' => config('site.sections'),
        ]);
    }

    public function update(InstitucionalRequest $request, Institucional $institucional): RedirectResponse
    {
        $data = $request->validated();
        $this->institucionalRepo->update($institucional->id, Arr::except($data, 'files'));
        $this->photos->add($institucional, $data['files'] ?? []);

        return redirect()->route('institucional.index')->with('success', 'Conteúdo salvo.');
    }

    public function destroy(Institucional $institucional): RedirectResponse
    {
        $this->institucionalRepo->destroy($institucional->id);

        return redirect()->route('institucional.index')->with('success', 'Conteúdo excluído.');
    }

    public function destroyFile(int $fileId, Institucional $institucional): HttpResponse
    {
        $this->photos->remove($institucional, $fileId);

        return response()->noContent();
    }
}
