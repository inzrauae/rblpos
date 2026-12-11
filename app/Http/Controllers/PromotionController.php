<?php

namespace App\Http\Controllers;

use App\Models\Promotion;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Carbon\Carbon;

class PromotionController extends Controller
{
    public function index(Request $request)
    {
        $promotions = Promotion::when($request->status, function ($q, $s) {
                if ($s === 'active')   $q->where('is_active', true)->where('end_date', '>=', now());
                if ($s === 'inactive') $q->where(fn($q2) => $q2->where('is_active', false)->orWhere('end_date', '<', now()));
                if ($s === 'upcoming') $q->where('start_date', '>', now());
            })
            ->when($request->type, fn($q,$t) => $q->where('type', $t))
            ->orderByDesc('created_at')
            ->paginate(15)->withQueryString();

        $stats = [
            'total'    => Promotion::count(),
            'active'   => Promotion::where('is_active', true)->where('end_date', '>=', now())->count(),
            'expired'  => Promotion::where('end_date', '<', now())->count(),
            'upcoming' => Promotion::where('start_date', '>', now())->count(),
        ];

        return view('promotions.index', compact('promotions','stats'));
    }

    public function create()
    {
        $categories = Category::where('is_active', true)->get();
        $products   = Product::where('is_active', true)->orderBy('name')->get();
        return view('promotions.create', compact('categories','products'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'                   => 'required|string|max:255',
            'code'                   => 'nullable|string|unique:promotions',
            'type'                   => 'required|in:percentage,fixed_amount,buy_x_get_y,package,category_discount,min_purchase',
            'value'                  => 'required|numeric|min:0',
            'applicable_to'          => 'required|in:all,category,product,customer_tier',
            'start_date'             => 'required|date',
            'end_date'               => 'required|date|after_or_equal:start_date',
            'is_active'              => 'boolean',
            'max_usage'              => 'nullable|integer|min:1',
            'max_usage_per_customer' => 'nullable|integer|min:1',
            'min_purchase_amount'    => 'nullable|numeric|min:0',
            'buy_quantity'           => 'nullable|integer|min:1',
            'get_quantity'           => 'nullable|integer|min:1',
            'description'            => 'nullable|string',
        ]);

        $data['category_ids']   = $request->input('category_ids', []);
        $data['product_ids']    = $request->input('product_ids', []);
        $data['customer_tiers'] = $request->input('customer_tiers', []);
        $data['is_active']      = $request->boolean('is_active', true);

        Promotion::create($data);
        return redirect()->route('promotions.index')->with('success', '✅ Promotion created!');
    }

    public function edit(Promotion $promotion)
    {
        $categories = Category::where('is_active', true)->get();
        $products   = Product::where('is_active', true)->orderBy('name')->get();
        return view('promotions.edit', compact('promotion','categories','products'));
    }

    public function update(Request $request, Promotion $promotion)
    {
        $data = $request->validate([
            'name'                   => 'required|string|max:255',
            'code'                   => 'nullable|string|unique:promotions,code,'.$promotion->id,
            'value'                  => 'required|numeric|min:0',
            'applicable_to'          => 'required|in:all,category,product,customer_tier',
            'start_date'             => 'required|date',
            'end_date'               => 'required|date|after_or_equal:start_date',
            'max_usage'              => 'nullable|integer|min:1',
            'min_purchase_amount'    => 'nullable|numeric|min:0',
            'description'            => 'nullable|string',
        ]);

        $data['category_ids']   = $request->input('category_ids', []);
        $data['product_ids']    = $request->input('product_ids', []);
        $data['customer_tiers'] = $request->input('customer_tiers', []);
        $data['is_active']      = $request->boolean('is_active');

        $promotion->update($data);
        return redirect()->route('promotions.index')->with('success', '✅ Promotion updated!');
    }

    public function destroy(Promotion $promotion)
    {
        $promotion->delete();
        return redirect()->route('promotions.index')->with('success', '🗑️ Promotion deleted.');
    }

    public function toggle(Promotion $promotion)
    {
        $promotion->update(['is_active' => !$promotion->is_active]);
        $status = $promotion->is_active ? 'activated' : 'deactivated';
        return back()->with('success', "✅ Promotion {$status}!");
    }
}
