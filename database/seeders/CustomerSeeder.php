<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Customer;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            ['code' => 'CUST-0001', 'name' => 'Malini Perera',    'phone' => '077-123-4567', 'email' => 'malini@example.com',   'tier' => 'platinum', 'loyalty_points' => 1250, 'total_spent' => 187500, 'total_orders' => 42],
            ['code' => 'CUST-0002', 'name' => 'Roshan Fernando',  'phone' => '071-234-5678', 'email' => 'roshan@example.com',   'tier' => 'gold',     'loyalty_points' => 620,  'total_spent' => 68000,  'total_orders' => 18],
            ['code' => 'CUST-0003', 'name' => 'Priya Dissanayake','phone' => '076-345-6789', 'email' => 'priya@example.com',    'tier' => 'silver',   'loyalty_points' => 280,  'total_spent' => 24500,  'total_orders' => 9],
            ['code' => 'CUST-0004', 'name' => 'Kamal Silva',      'phone' => '072-456-7890', 'email' => 'kamal@example.com',    'tier' => 'bronze',   'loyalty_points' => 85,   'total_spent' => 7200,   'total_orders' => 4],
        ];

        foreach ($customers as $data) {
            Customer::firstOrCreate(['code' => $data['code']], array_merge($data, ['is_active' => true, 'city' => 'Colombo', 'country' => 'Sri Lanka']));
        }
    }
}
