<?php

namespace App\Repositories\Product;

use App\Models\Product;
use App\Repositories\BaseRepository;
use Illuminate\Support\Collection;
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
        $this->rearrange(function (Collection $current) use ($ids) {
            $moved = array_values(array_filter(array_unique($ids), fn ($id) => $current->contains($id)));
            $next = 0;

            return $current->map(function (int $id) use ($moved, &$next) {
                return in_array($id, $moved) ? $moved[$next++] : $id;
            });
        });
    }

    /** Leva a peça para a posição, contada a partir de 1. Acima do total, vai para o fim. */
    public function moveTo(Product $product, int $position): void
    {
        $this->rearrange(function (Collection $current) use ($product, $position) {
            $others = $current->reject(fn (int $id) => $id === $product->id)->values();
            $others->splice($position - 1, 0, [$product->id]);

            return $others;
        });
    }

    /** Lugar da peça na lista do painel, a partir de 1. */
    public function position(Product $product): int
    {
        return Product::orderBy('order')->orderBy('id')->pluck('id')->search($product->id) + 1;
    }

    /** @param  callable(Collection<int, int>): Collection<int, int>  $arrange  recebe e devolve os ids em ordem */
    private function rearrange(callable $arrange): void
    {
        DB::transaction(function () use ($arrange) {
            $orders = Product::orderBy('order')->orderBy('id')->lockForUpdate()->pluck('order', 'id');

            foreach ($arrange($orders->keys())->values() as $index => $id) {
                if ((int) $orders[$id] !== $index + 1) {
                    Product::whereKey($id)->update(['order' => $index + 1]);
                }
            }
        });
    }
}
