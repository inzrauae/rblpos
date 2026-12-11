<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Category;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        // Stocked products (each gets a first stock batch)
        $products = [
            ['cat' => 'Electronics', 'name' => 'Wireless Mouse',            'sku' => 'ELC-0001', 'unit' => 'piece', 'cost' => 1800, 'sell' => 2800, 'qty' => 25],
            ['cat' => 'Electronics', 'name' => 'USB Keyboard',              'sku' => 'ELC-0002', 'unit' => 'piece', 'cost' => 2200, 'sell' => 3500, 'qty' => 15],
            ['cat' => 'Electronics', 'name' => '32GB USB Flash Drive',      'sku' => 'ELC-0003', 'unit' => 'piece', 'cost' => 900,  'sell' => 1500, 'qty' => 40],
            ['cat' => 'Electronics', 'name' => 'LED Desk Lamp',             'sku' => 'ELC-0004', 'unit' => 'piece', 'cost' => 2500, 'sell' => 3900, 'qty' => 8],
            ['cat' => 'Accessories', 'name' => 'Wired Earphones',           'sku' => 'ACC-0001', 'unit' => 'piece', 'cost' => 450,  'sell' => 850,  'qty' => 60],
            ['cat' => 'Accessories', 'name' => 'USB-C Cable 1m',            'sku' => 'ACC-0002', 'unit' => 'piece', 'cost' => 300,  'sell' => 650,  'qty' => 80],
            ['cat' => 'Accessories', 'name' => 'Laptop Sleeve 15"',         'sku' => 'ACC-0003', 'unit' => 'piece', 'cost' => 1600, 'sell' => 2600, 'qty' => 12],
            ['cat' => 'Stationery',  'name' => 'A4 Paper Ream (500 sheets)', 'sku' => 'STN-0001', 'unit' => 'box',   'cost' => 1400, 'sell' => 1950, 'qty' => 30],
            ['cat' => 'Stationery',  'name' => 'Ballpoint Pen (Blue)',      'sku' => 'STN-0002', 'unit' => 'piece', 'cost' => 20,   'sell' => 40,   'qty' => 300],
            ['cat' => 'Stationery',  'name' => 'Spiral Notebook A5',        'sku' => 'STN-0003', 'unit' => 'piece', 'cost' => 180,  'sell' => 320,  'qty' => 100],
            ['cat' => 'Household',   'name' => 'Extension Cord 4-way',      'sku' => 'HSE-0001', 'unit' => 'piece', 'cost' => 1200, 'sell' => 1900, 'qty' => 20],
            ['cat' => 'Household',   'name' => 'AA Batteries (4 pack)',     'sku' => 'HSE-0002', 'unit' => 'set',   'cost' => 350,  'sell' => 600,  'qty' => 2],
        ];

        foreach ($products as $data) {
            $category = Category::where('name', $data['cat'])->first();
            if (!$category) continue;

            $product = Product::firstOrCreate(
                ['sku' => $data['sku']],
                [
                    'type'                => Product::TYPE_PRODUCT,
                    'category_id'         => $category->id,
                    'name'                => $data['name'],
                    'unit'                => $data['unit'],
                    'low_stock_threshold' => 3,
                    'is_active'           => true,
                ]
            );

            if ($product->wasRecentlyCreated) {
                ProductBatch::create([
                    'product_id'       => $product->id,
                    'batch_number'     => 'BATCH-001',
                    'purchase_date'    => now()->subDays(rand(10, 60)),
                    'cost_price'       => $data['cost'],
                    'selling_price'    => $data['sell'],
                    'quantity'         => $data['qty'],
                    'original_quantity'=> $data['qty'],
                    'supplier'         => 'Default Supplier',
                    'is_current'       => true,
                ]);
            }
        }

        // Services (fixed price, no stock)
        $services = [
            ['name' => 'Delivery (within city)',    'sku' => 'SRV-0001', 'unit' => 'job',     'price' => 500],
            ['name' => 'Installation / Setup',      'sku' => 'SRV-0002', 'unit' => 'job',     'price' => 2500],
            ['name' => 'Consultation (1 hour)',     'sku' => 'SRV-0003', 'unit' => 'hour',    'price' => 3000],
            ['name' => 'Printing & Photocopy',      'sku' => 'SRV-0004', 'unit' => 'piece',   'price' => 15],
            ['name' => 'Gift Wrapping',             'sku' => 'SRV-0005', 'unit' => 'piece',   'price' => 250],
        ];

        $serviceCategory = Category::where('name', 'Services')->first();
        foreach ($services as $data) {
            Product::firstOrCreate(
                ['sku' => $data['sku']],
                [
                    'type'                => Product::TYPE_SERVICE,
                    'category_id'         => $serviceCategory?->id ?? Category::first()->id,
                    'name'                => $data['name'],
                    'unit'                => $data['unit'],
                    'service_price'       => $data['price'],
                    'low_stock_threshold' => 0,
                    'is_active'           => true,
                ]
            );
        }
    }
}
