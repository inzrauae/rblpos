<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name'      => 'Admin User',
                'email'     => 'admin@myshop.lk',
                'password'  => Hash::make('admin123'),
                'role'      => 'admin',
                'is_active' => true,
            ],
            [
                'name'      => 'Store Manager',
                'email'     => 'manager@myshop.lk',
                'password'  => Hash::make('manager123'),
                'role'      => 'manager',
                'is_active' => true,
            ],
            [
                'name'      => 'Cashier One',
                'email'     => 'cashier@myshop.lk',
                'password'  => Hash::make('cashier123'),
                'role'      => 'cashier',
                'is_active' => true,
            ],
        ];

        foreach ($users as $userData) {
            User::updateOrCreate(['email' => $userData['email']], $userData);
        }
    }
}
