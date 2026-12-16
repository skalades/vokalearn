<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            Smkn2GarutSeeder::class,
            PemetaanTopografiMaterialSeeder::class,
            PemetaanTopografiCbtSeeder::class,
        ]);
    }
}
