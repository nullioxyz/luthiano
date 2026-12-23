<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Prepara um banco novo, inclusive o de produção. Pode rodar de novo: só entra o que falta. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([UserSeeder::class, CatalogSeeder::class]);
    }
}
