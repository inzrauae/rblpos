<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Electronics',   'icon' => '🔌', 'color' => '#7c3aed', 'sku_prefix' => 'ELC', 'is_active' => true],
            ['name' => 'Accessories',   'icon' => '🎧', 'color' => '#d97706', 'sku_prefix' => 'ACC', 'is_active' => true],
            ['name' => 'Stationery',    'icon' => '✏️', 'color' => '#2563eb', 'sku_prefix' => 'STN', 'is_active' => true],
            ['name' => 'Household',     'icon' => '🏠', 'color' => '#059669', 'sku_prefix' => 'HSE', 'is_active' => true],
            ['name' => 'Services',      'icon' => '🛠️', 'color' => '#0891b2', 'sku_prefix' => 'SRV', 'is_active' => true],
        ];

        foreach ($categories as $cat) {
            Category::firstOrCreate(['name' => $cat['name']], $cat);
        }
    }
}
