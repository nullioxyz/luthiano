<?php

namespace App\Repositories\Product;

use App\Models\Product;
use App\Repositories\BaseRepository;
use Illuminate\Support\Facades\DB;

class ProductRepository extends BaseRepository
{
    public function __construct(Product $model)
    {
        parent::__construct($model);
    }

    /**
     * Reordena as peças recebidas entre os lugares que elas já ocupavam. Assim, arrastar na
     * segunda página da lista não mexe nas peças da primeira.
     *
     * @param  array<int, int>  $ids
     */
    public function reorder(array $ids): void
    {
        DB::transaction(function () use ($ids) {
            $current = Product::orderBy('order')->orderBy('id')->lockForUpdate()->pluck('order', 'id');
            $moved = array_values(array_filter(array_unique($ids), fn ($id) => $current->has($id)));
            $position = 0;

            foreach ($current->keys() as $index => $id) {
                $next = in_array($id, $moved) ? $moved[$position++] : $id;

                if ((int) $current[$next] !== $index + 1) {
                    Product::whereKey($next)->update(['order' => $index + 1]);
                }
            }
        });
    }
}
