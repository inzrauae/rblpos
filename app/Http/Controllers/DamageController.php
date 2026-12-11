<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\StockAdjustment;
use App\Models\ReturnItem;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DamageController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->get('search', '');
        $tab    = $request->get('tab', 'returns');

        // Damaged items from returns (disposition = damaged_stock)
        $returnDamaged = ReturnItem::with(['returnOrder'])
            ->where('disposition', 'damaged_stock')
            ->when($search, fn($q, $s) => $q->where('product_name', 'like', "%{$s}%"))
            ->orderByDesc('created_at')
            ->paginate(20, ['*'], 'rpage')
            ->withQueryString();

        // Manual damage records
        $manualDamage = StockAdjustment::with(['product', 'batch'])
            ->where('type', 'damage')
            ->when($search, fn($q, $s) =>
                $q->whereHas('product', fn($q2) => $q2->where('name', 'like', "%{$s}%"))
            )
            ->orderByDesc('created_at')
            ->paginate(20, ['*'], 'mpage')
            ->withQueryString();

        // Stats
        $totalReturnDamage  = ReturnItem::where('disposition', 'damaged_stock')->sum('quantity');
        $totalManualDamage  = StockAdjustment::where('type', 'damage')->sum(DB::raw('ABS(quantity_change)'));
        $totalDamageValue   = ReturnItem::where('disposition', 'damaged_stock')
                                ->sum(DB::raw('quantity * unit_price'));
        $manualDamageValue  = StockAdjustment::with('batch')
                                ->where('type', 'damage')
                                ->get()
                                ->sum(fn($a) => abs($a->quantity_change) * ($a->batch?->cost_price ?? 0));

        // Products for the form
        $products   = Product::goods()->with(['batches' => fn($q) => $q->where('quantity', '>', 0)])
                        ->where('is_active', true)->orderBy('name')->get();
        $categories = Category::where('is_active', true)->get();

        $settings = \App\Models\Setting::getAllAsArray();

        return view('damage.index', compact(
            'returnDamaged', 'manualDamage',
            'totalReturnDamage', 'totalManualDamage',
            'totalDamageValue', 'manualDamageValue',
            'products', 'categories', 'settings', 'tab'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'batch_id'   => 'required|exists:product_batches,id',
            'quantity'   => 'required|integer|min:1',
            'reason'     => 'required|string|max:500',
        ]);

        $batch = ProductBatch::with('product')->findOrFail($request->batch_id);

        if ($request->quantity > $batch->quantity) {
            return back()->withErrors(['quantity' => 'Damage quantity (' . $request->quantity . ') exceeds available stock (' . $batch->quantity . ')'])->withInput();
        }

        DB::transaction(function () use ($request, $batch) {
            $before = $batch->quantity;
            $after  = $before - $request->quantity;

            $batch->update(['quantity' => $after]);

            StockAdjustment::create([
                'product_id'      => $batch->product_id,
                'batch_id'        => $batch->id,
                'type'            => 'damage',
                'quantity_before' => $before,
                'quantity_change' => -$request->quantity,
                'quantity_after'  => $after,
                'reason'          => $request->reason,
                'adjusted_by'     => auth()->user()?->name ?? 'Staff',
            ]);
        });

        return back()->with('success', '✅ Damage of ' . $request->quantity . ' unit(s) recorded for ' . $batch->product->name . '.');
    }
}
