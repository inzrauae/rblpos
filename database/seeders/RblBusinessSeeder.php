<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class RblBusinessSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'shop_name' => 'RBL MARKETING AGENCY PVT (LTD)',
            'shop_address' => 'Hemmathagama, Mawanella',
            'shop_phone' => '0740089006',
            'shop_whatsapp' => '0779064500',
            'shop_email' => 'rblmarketingagency@gmail.com',
            'currency_symbol' => 'LKR',
            'currency_code' => 'LKR',
            'receipt_header' => 'Branding & Design | Digital Marketing | Social Media Management | Content Creation | Business Promotion',
            'receipt_footer' => 'Thank You for Choosing RBL Marketing Agency! Your Business Growth Is Our Priority.',
            'bank_name' => 'Hatton National Bank (HNB)',
            'bank_account_name' => 'B V S Anuruddika',
            'bank_account_number' => '181020069946',
            'invoice_terms' => 'Your Business Growth Is Our Priority.',
        ] as $key => $value) {
            Setting::set($key, $value);
        }
    }
}
