<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name_en' => 'Delicacies', 'name_fil' => 'Kakanin', 'name_bisaya' => 'Kalan-on ug Pasalubong', 'slug' => 'delicacies', 'type' => 'delicacy', 'icon' => '🍡'],
            ['name_en' => 'Handicrafts', 'name_fil' => 'Handicraft', 'name_bisaya' => 'Hinimo sa Kamot', 'slug' => 'handicrafts', 'type' => 'handicraft', 'icon' => '🧺'],
            ['name_en' => 'Fresh Produce', 'name_fil' => 'Sariwang Produkto', 'name_bisaya' => 'Presko nga Abot', 'slug' => 'produce', 'type' => 'produce', 'icon' => '🌿'],
            ['name_en' => 'Woven Products', 'name_fil' => 'Inayid', 'name_bisaya' => 'Linala', 'slug' => 'woven', 'type' => 'handicraft', 'icon' => '🧵'],
            ['name_en' => 'Preserved Foods', 'name_fil' => 'Inatsara', 'name_bisaya' => 'Gipreserba nga Pagkaon', 'slug' => 'preserved', 'type' => 'delicacy', 'icon' => '🫙'],
            ['name_en' => 'Honey & Bee Products', 'name_fil' => 'Pulot', 'name_bisaya' => 'Dugos', 'slug' => 'honey', 'type' => 'produce', 'icon' => '🍯'],
            ['name_en' => 'Coconut Products', 'name_fil' => 'Produktong Niyog', 'name_bisaya' => 'Produkto sa Lubi', 'slug' => 'coconut', 'type' => 'delicacy', 'icon' => '🥥'],
            ['name_en' => 'Bamboo Crafts', 'name_fil' => 'Bumbong', 'name_bisaya' => 'Hinimo sa Kawayan', 'slug' => 'bamboo', 'type' => 'handicraft', 'icon' => '🎋'],
            // Catch-all, always listed last (Category::scopeOrdered()).
            ['name_en' => 'Others', 'name_fil' => 'Iba pa', 'name_bisaya' => 'Uban pa', 'slug' => 'others', 'type' => 'other', 'icon' => '📦'],
        ];

        foreach ($categories as $cat) {
            Category::firstOrCreate(['slug' => $cat['slug']], $cat);
        }
    }
}
