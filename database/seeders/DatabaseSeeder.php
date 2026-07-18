<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            BarangaySeeder::class,
            CategorySeeder::class,
            UserSeeder::class,
            PickupPointSeeder::class,
            ProductSeeder::class,
        ]);
    }
}
