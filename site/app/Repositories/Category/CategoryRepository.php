<?php

namespace App\Repositories\Category;

use App\Models\Category;
use App\Repositories\BaseRepository;

class CategoryRepository extends BaseRepository
{
    protected $model;

    public function __construct(Category $model)
    {
        $this->model = $model;
    }

    public function toSelectCategories(): array
    {
        return $this->model->orderBy('order')->get()
            ->map(fn (Category $category) => ['label' => $category->title, 'value' => $category->id])
            ->all();
    }
}
