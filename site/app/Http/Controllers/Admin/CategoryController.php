<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Repositories\Category\CategoryRepository;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryRepository $categoryRepo) {}

    public function index(): Response
    {
        return Inertia::render('Category/Index', [
            'categories' => $this->categoryRepo->orderBy('order', 'asc')->paginate(20),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Category/Create');
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $this->categoryRepo->create($request->validated());

        return redirect()->route('category.index')->with('success', 'Categoria salva.');
    }

    public function edit(Category $category): Response
    {
        return Inertia::render('Category/Edit', ['category' => $category]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $this->categoryRepo->update($category->id, $request->validated());

        return redirect()->route('category.index')->with('success', 'Categoria salva.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return redirect()->route('category.index')
                ->with('warning', 'Esta categoria não está vazia. Mova ou exclua o que há nela antes.');
        }

        $this->categoryRepo->destroy($category->id);

        return redirect()->route('category.index')->with('success', 'Categoria excluída.');
    }
}
