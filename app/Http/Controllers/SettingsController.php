<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    public function index()
    {
        $settings   = Setting::getAllAsArray();
        $categories = Category::withCount('products')->orderBy('name')->get();
        return view('settings.index', compact('settings', 'categories'));
    }

    public function update(Request $request)
    {
        $group = $request->input('group', 'general');

        $rules = match ($group) {
            'general' => [
                'settings.shop_name'    => 'required|string|max:100',
                'settings.shop_address' => 'nullable|string|max:500',
                'settings.shop_phone'   => 'nullable|string|max:30',
                'settings.shop_email'   => 'nullable|email|max:100',
                'settings.shop_website' => 'nullable|url|max:200',
                'settings.tax_number'   => 'nullable|string|max:100',
            ],
            'logo' => [
                'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:2048',
            ],
            'pos' => [
                'settings.pos_view_mode'         => 'required|in:visual,keyboard',
                'settings.pos_show_sku'          => 'nullable|boolean',
                'settings.pos_show_stock'        => 'nullable|boolean',
                'settings.pos_items_per_row'     => 'nullable|integer|min:2|max:8',
                'settings.keyboard_scan_beep'    => 'nullable|boolean',
            ],
            'tax' => [
                'settings.currency_symbol'   => 'required|string|max:5',
                'settings.currency_code'     => 'required|string|max:10',
                'settings.tax_rate'          => 'required|numeric|min:0|max:100',
                'settings.tax_enabled'       => 'nullable|boolean',
                'settings.tax_label'         => 'nullable|string|max:20',
            ],
            'receipt' => [
                'settings.receipt_header'     => 'nullable|string|max:500',
                'settings.receipt_footer'     => 'nullable|string|max:500',
                'settings.receipt_show_logo'  => 'nullable|boolean',
                'settings.receipt_show_tax'   => 'nullable|boolean',
                'settings.receipt_paper_size' => 'required|in:58mm,80mm,A4',
                'settings.receipt_copies'     => 'required|integer|min:1|max:5',
                'settings.invoice_terms'      => 'nullable|string|max:1000',
            ],
            'loyalty' => [
                'settings.loyalty_points_rate'     => 'required|numeric|min:0',
                'settings.loyalty_redemption_rate' => 'required|numeric|min:0',
                'settings.loyalty_enabled'         => 'nullable|boolean',
            ],
            default => [],
        };

        $validated = $request->validate($rules);

        if ($group === 'logo') {
            if ($request->hasFile('logo')) {
                $old = Setting::get('logo_path');
                if ($old) Storage::disk('public')->delete($old);
                $path = $request->file('logo')->store('shop', 'public');
                Setting::set('logo_path', $path);
            }
            return back()->with('success', 'Logo updated!');
        }

        $settingsData = $validated['settings'] ?? [];

        // Handle checkboxes (not sent when unchecked)
        $boolKeys = [
            'tax_enabled','receipt_show_logo','receipt_show_tax',
            'loyalty_enabled','pos_show_sku','pos_show_stock','keyboard_scan_beep',
        ];
        foreach ($boolKeys as $key) {
            if (isset($settingsData[$key]) || $group === 'pos' || $group === 'receipt' || $group === 'tax' || $group === 'loyalty') {
                $settingsData[$key] = isset($settingsData[$key]) ? '1' : '0';
            }
        }

        foreach ($settingsData as $key => $value) {
            Setting::set($key, $value ?? '');
        }

        return back()->with('success', 'Settings saved!');
    }
}
