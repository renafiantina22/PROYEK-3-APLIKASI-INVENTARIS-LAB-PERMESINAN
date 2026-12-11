<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AkunAwalSeeder::class,
            InventarisAwalSeeder::class,
            PaketPraktikumSeeder::class,
            OperasionalContohSeeder::class,
        ]);
    }
}
