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
                if ($s === 'active')   $q->where('is_active', true)->where(fn($q2) => $q2->whereNull('end_date')->orWhereDate('end_date', '>=', now()));
                if ($s === 'inactive') $q->where(fn($q2) => $q2->where('is_active', false)->orWhereDate('end_date', '<', now()));
                if ($s === 'upcoming') $q->where('start_date', '>', now());
            })
            ->when($request->type, fn($q,$t) => $q->where('type', $t))
            ->orderByDesc('created_at')
            ->paginate(15)->withQueryString();

        $stats = [
            'total'    => Promotion::count(),
            'active'   => Promotion::where('is_active', true)->where(fn($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', now()))->count(),
            'expired'  => Promotion::whereDate('end_date', '<', now())->count(),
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
        Promotion::create($this->validated($request));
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
        $promotion->update($this->validated($request, $promotion));
        return redirect()->route('promotions.index')->with('success', '✅ Promotion updated!');
    }

    /** One set of rules for create and edit, matching what the form sends. */
    private function validated(Request $request, ?Promotion $promotion = null): array
    {
        $type = $request->input('type');

        $data = $request->validate([
            'name'                   => 'required|string|max:255',
            'code'                   => ['nullable', 'string', 'max:50', \Illuminate\Validation\Rule::unique('promotions', 'code')->ignore($promotion?->id)],
            'type'                   => 'required|in:percentage,fixed_amount,buy_x_get_y,category_discount,min_purchase',
            'value'                  => [$type === 'buy_x_get_y' ? 'nullable' : 'required', 'numeric', 'min:0',
                                         in_array($type, ['percentage', 'category_discount']) ? 'max:100' : 'max:99999999'],
            'applicable_to'          => 'nullable|in:all,category,product,customer_tier',
            'category_ids'           => [$type === 'category_discount' || $request->applicable_to === 'category' ? 'required' : 'nullable', 'array'],
            'category_ids.*'         => 'integer|exists:categories,id',
            'product_ids'            => [$type !== 'category_discount' && $request->applicable_to === 'product' ? 'required' : 'nullable', 'array'],
            'product_ids.*'          => 'integer|exists:products,id',
            'customer_tiers'         => [$type !== 'category_discount' && $request->applicable_to === 'customer_tier' ? 'required' : 'nullable', 'array'],
            'customer_tiers.*'       => 'in:bronze,silver,gold,platinum',
            'start_date'             => 'nullable|date',
            'end_date'               => 'nullable|date|after_or_equal:start_date',
            'max_usage'              => 'nullable|integer|min:1',
            'max_usage_per_customer' => 'nullable|integer|min:1',
            'min_purchase_amount'    => [$type === 'min_purchase' ? 'required' : 'nullable', 'numeric', 'min:0'],
            'buy_quantity'           => [$type === 'buy_x_get_y' ? 'required' : 'nullable', 'integer', 'min:1'],
            'get_quantity'           => [$type === 'buy_x_get_y' ? 'required' : 'nullable', 'integer', 'min:1'],
            'description'            => 'nullable|string',
        ], [
            'category_ids.required'   => 'Tick at least one category.',
            'product_ids.required'    => 'Tick at least one product or service.',
            'customer_tiers.required' => 'Tick at least one customer tier.',
        ]);

        $data['value']          = (float) ($data['value'] ?? 0);
        $data['code']           = ($data['code'] ?? null) ?: null;
        $data['applicable_to']  = $type === 'category_discount' ? 'category' : ($data['applicable_to'] ?? 'all');
        $data['category_ids']   = array_map('intval', $request->input('category_ids', []));
        $data['product_ids']    = array_map('intval', $request->input('product_ids', []));
        $data['customer_tiers'] = $request->input('customer_tiers', []);
        $data['is_active']      = $request->boolean('is_active');

        return $data;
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
