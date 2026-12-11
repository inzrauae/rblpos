<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Promotion;

class PromotionSeeder extends Seeder
{
    public function run(): void
    {
        $promos = [
            [
                'name'       => 'Welcome Discount 10%',
                'code'       => 'WELCOME10',
                'type'       => 'percentage',
                'value'      => 10,
                'is_active'  => true,
                'max_usage'  => 100,
            ],
            [
                'name'       => 'Buy 2 Get 1 Free',
                'type'       => 'buy_x_get_y',
                'value'      => 0,
                'buy_quantity'=> 2,
                'get_quantity'=> 1,
                'is_active'  => true,
            ],
            [
                'name'       => 'Rs. 500 Off on Rs. 10,000+',
                'code'       => 'SAVE500',
                'type'       => 'fixed_amount',
                'value'      => 500,
                'is_active'  => true,
            ],
            [
                'name'       => 'Dinnerware 15% Off',
                'type'       => 'category_discount',
                'value'      => 15,
                'is_active'  => false,
                'start_date' => now(),
                'end_date'   => now()->addDays(30),
            ],
        ];

        foreach ($promos as $data) {
            Promotion::firstOrCreate(['name' => $data['name']], $data);
        }
    }
}
