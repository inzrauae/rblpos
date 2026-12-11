<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = PurchaseOrder::with('supplier')
            ->when($request->search, fn($q, $s) =>
                $q->where(function($q2) use ($s) {
                    $q2->where('po_number', 'like', "%{$s}%")
                       ->orWhereHas('supplier', fn($sq) => $sq->where('name', 'like', "%{$s}%"));
                })
            )
            ->when($request->status, fn($q, $s) => $q->where('status', $s));

        $statusCounts = PurchaseOrder::selectRaw('status, COUNT(*) as cnt')->groupBy('status')
            ->pluck('cnt', 'status')->toArray();

        $orders   = $query->orderByDesc('created_at')->paginate(20)->withQueryString();
        $settings = Setting::getAllAsArray();
        return view('purchase-orders.index', compact('orders', 'statusCounts', 'settings'));
    }

    public function create()
    {
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $products  = Product::goods()->with(['batches' => fn($q) => $q->where('is_current', true)])
            ->where('is_active', true)->orderBy('name')->get();
        $settings  = Setting::getAllAsArray();
        return view('purchase-orders.create', compact('suppliers', 'products', 'settings'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id'   => 'required|exists:suppliers,id',
            'order_date'    => 'required|date',
            'expected_date' => 'nullable|date|after_or_equal:order_date',
            'shipping_cost' => 'nullable|numeric|min:0',
            'notes'         => 'nullable|string',
            'items'         => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.qty_ordered' => 'required|integer|min:1',
            'items.*.unit_cost'   => 'required|numeric|min:0',
        ]);

        return DB::transaction(function () use ($data, $request) {
            $subtotal = 0;
            foreach ($data['items'] as $item) {
                $subtotal += $item['qty_ordered'] * $item['unit_cost'];
            }
            $shippingCost = (float)($data['shipping_cost'] ?? 0);
            $total = $subtotal + $shippingCost;

            $po = PurchaseOrder::create([
                'po_number'     => PurchaseOrder::generatePoNumber(),
                'supplier_id'   => $data['supplier_id'],
                'status'        => 'draft',
                'order_date'    => $data['order_date'],
                'expected_date' => $data['expected_date'] ?? null,
                'subtotal'      => round($subtotal, 2),
                'shipping_cost' => round($shippingCost, 2),
                'total'         => round($total, 2),
                'notes'         => $data['notes'] ?? null,
                'created_by'    => auth()->user()?->name,
            ]);

            foreach ($data['items'] as $item) {
                PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'product_id'        => $item['product_id'],
                    'qty_ordered'       => $item['qty_ordered'],
                    'qty_received'      => 0,
                    'unit_cost'         => $item['unit_cost'],
                    'line_total'        => round($item['qty_ordered'] * $item['unit_cost'], 2),
                    'notes'             => $item['notes'] ?? null,
                ]);
            }

            return redirect()->route('purchase-orders.show', $po)
                ->with('success', "Purchase Order {$po->po_number} created!");
        });
    }

    public function show(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load(['supplier', 'items.product', 'grns.items.product']);
        $settings = Setting::getAllAsArray();
        return view('purchase-orders.show', compact('purchaseOrder', 'settings'));
    }

    public function markSent(PurchaseOrder $purchaseOrder)
    {
        if ($purchaseOrder->status === 'draft') {
            $purchaseOrder->update(['status' => 'sent', 'sent_at' => now()]);
        }
        return back()->with('success', 'PO marked as Sent to supplier.');
    }

    public function cancel(PurchaseOrder $purchaseOrder)
    {
        if (in_array($purchaseOrder->status, ['draft', 'sent'])) {
            $purchaseOrder->update(['status' => 'cancelled']);
        }
        return back()->with('success', 'Purchase Order cancelled.');
    }

    public function print(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load(['supplier', 'items.product']);
        $settings = Setting::getAllAsArray();
        return view('purchase-orders.print', compact('purchaseOrder', 'settings'));
    }

    public function destroy(PurchaseOrder $purchaseOrder)
    {
        if ($purchaseOrder->status !== 'draft') {
            return back()->with('error', 'Only draft POs can be deleted.');
        }
        $purchaseOrder->delete();
        return redirect()->route('purchase-orders.index')->with('success', 'PO deleted.');
    }
}
