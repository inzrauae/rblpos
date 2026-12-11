<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\StockAdjustment;
use App\Models\Category;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::goods()->with(['category', 'batches'])
            ->where('is_active', true)
            ->when($request->search, fn($q,$s) =>
                $q->where(fn($w) => $w->where('name','like',"%{$s}%")->orWhere('sku','like',"%{$s}%")))
            ->when($request->category_id, fn($q,$c) => $q->where('category_id', $c))
            ->when($request->stock_status, function ($q, $status) {
                $q->get()->filter(fn($p) => match($status) {
                    'low'  => $p->total_stock > 0 && $p->total_stock <= $p->low_stock_threshold,
                    'out'  => $p->total_stock <= 0,
                    'good' => $p->total_stock > $p->low_stock_threshold,
                    default => true,
                });
            });

        $products   = $query->orderBy('name')->paginate(20)->withQueryString();
        $categories = Category::where('is_active', true)->get();

        $totalValue = DB::table('product_batches')
            ->join('products','product_batches.product_id','=','products.id')
            ->where('products.is_active', true)
            ->sum(DB::raw('product_batches.quantity * product_batches.cost_price'));

        $retailValue = DB::table('product_batches')
            ->join('products','product_batches.product_id','=','products.id')
            ->where('products.is_active', true)
            ->sum(DB::raw('product_batches.quantity * product_batches.selling_price'));

        $lowStockCount = Product::goods()->where('is_active', true)->get()
            ->filter(fn($p) => $p->total_stock > 0 && $p->total_stock <= $p->low_stock_threshold)
            ->count();

        $outOfStockCount = Product::goods()->where('is_active', true)->get()
            ->filter(fn($p) => $p->total_stock <= 0)
            ->count();

        $recentAdjustments = StockAdjustment::with(['product','batch'])
            ->orderByDesc('created_at')->limit(10)->get();

        $totalItems = Product::goods()->where('is_active', true)->get()->sum(fn($p) => $p->total_stock);

        $settings = Setting::getAllAsArray();

        return view('inventory.index', compact(
            'products','categories','totalValue','retailValue',
            'lowStockCount','outOfStockCount','recentAdjustments',
            'totalItems','settings'
        ))->with([
            'lowStock'   => $lowStockCount,
            'outOfStock' => $outOfStockCount,
        ]);
    }

    public function adjust(Request $request)
    {
        $request->validate([
            'batch_id'       => 'required|exists:product_batches,id',
            'type'           => 'required|in:add,remove,correction',
            'quantity_change'=> 'required|integer',
            'reason'         => 'required|string|max:255',
        ]);

        $batch  = ProductBatch::with('product')->findOrFail($request->batch_id);
        $before = $batch->quantity;
        $change = (int) $request->quantity_change;

        $after = match($request->type) {
            'add'        => $before + abs($change),
            'remove'     => max(0, $before - abs($change)),
            'correction' => max(0, $change),
        };

        $batch->update(['quantity' => $after]);
        if ($after > 0) $batch->update(['is_current' => true]);

        StockAdjustment::create([
            'product_id'      => $batch->product_id,
            'batch_id'        => $batch->id,
            'type'            => $request->type,
            'quantity_before' => $before,
            'quantity_change' => $after - $before,
            'quantity_after'  => $after,
            'reason'          => $request->reason,
            'adjusted_by'     => auth()->user()?->name ?? 'Staff',
        ]);

        return back()->with('success', "✅ Stock adjusted from {$before} to {$after}.");
    }
}
