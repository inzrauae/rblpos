<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'shop_name'                => 'My Shop',
            'shop_address'             => 'No. 15, Main Street, Colombo 03',
            'shop_phone'               => '+94 11 234 5678',
            'shop_email'               => 'info@myshop.lk',
            'currency_symbol'          => 'Rs.',
            'currency_code'            => 'LKR',
            'tax_rate'                 => '0',
            'tax_enabled'              => '0',
            'loyalty_enabled'          => '1',
            'loyalty_points_per_unit'  => '1',
            'silver_threshold'         => '10000',
            'gold_threshold'           => '50000',
            'platinum_threshold'       => '150000',
            'receipt_footer'           => 'Thank you for your business!',
            'receipt_show_logo'        => '1',
            'tax_label'                => 'VAT',
            'invoice_terms'            => 'Payment is due on receipt. Goods sold can be exchanged within 7 days with this invoice.',
        ];

        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
