<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Guitarras', 'Baixos', 'Violões & cia', 'Amplificadores', 'Pedais'] as $order => $title) {
            Category::query()->firstOrCreate(['title' => $title], ['order' => $order + 1]);
        }

        $this->call(UserSeeder::class);
    }
}
