<?php

namespace App\Http\Controllers;

use App\Models\Grn;
use App\Models\GrnItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\ProductBatch;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GrnController extends Controller
{
    public function index(Request $request)
    {
        $query = Grn::with(['supplier', 'purchaseOrder'])
            ->when($request->search, fn($q, $s) =>
                $q->where(function($q2) use ($s) {
                    $q2->where('grn_number', 'like', "%{$s}%")
                       ->orWhere('invoice_number', 'like', "%{$s}%")
                       ->orWhereHas('supplier', fn($sq) => $sq->where('name', 'like', "%{$s}%"));
                })
            );

        $grns     = $query->orderByDesc('received_date')->paginate(20)->withQueryString();
        $settings = Setting::getAllAsArray();
        return view('grn.index', compact('grns', 'settings'));
    }

    public function create(Request $request)
    {
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $products  = Product::goods()->where('is_active', true)->orderBy('name')->get();
        $settings  = Setting::getAllAsArray();

        // Pre-load from a PO if provided
        $po = null;
        if ($request->po_id) {
            $po = PurchaseOrder::with(['supplier', 'items.product'])->find($request->po_id);
        }

        return view('grn.create', compact('suppliers', 'products', 'settings', 'po'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id'      => 'required|exists:suppliers,id',
            'purchase_order_id'=> 'nullable|exists:purchase_orders,id',
            'received_date'    => 'required|date',
            'invoice_number'   => 'nullable|string|max:100',
            'notes'            => 'nullable|string',
            'items'            => 'required|array|min:1',
            'items.*.product_id'           => 'required|exists:products,id',
            'items.*.qty_received'         => 'required|integer|min:1',
            'items.*.unit_cost'            => 'required|numeric|min:0',
            'items.*.selling_price'        => 'nullable|numeric|min:0',
            'items.*.purchase_order_item_id' => 'nullable|exists:purchase_order_items,id',
            'items.*.batch_number'         => 'nullable|string|max:100',
            'items.*.expiry_date'          => 'nullable|date',
        ]);

        return DB::transaction(function () use ($data) {
            $invoiceTotal = 0;
            foreach ($data['items'] as $item) {
                $invoiceTotal += $item['qty_received'] * $item['unit_cost'];
            }

            $grn = Grn::create([
                'grn_number'        => Grn::generateGrnNumber(),
                'purchase_order_id' => $data['purchase_order_id'] ?? null,
                'supplier_id'       => $data['supplier_id'],
                'received_date'     => $data['received_date'],
                'received_by'       => auth()->user()?->name,
                'invoice_number'    => $data['invoice_number'] ?? null,
                'invoice_total'     => round($invoiceTotal, 2),
                'status'            => 'confirmed',
                'notes'             => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);

                // Deactivate all current batches for this product
                ProductBatch::where('product_id', $product->id)
                    ->where('is_current', true)
                    ->update(['is_current' => false]);

                // Create new batch from GRN
                $batch = ProductBatch::create([
                    'product_id'        => $product->id,
                    'batch_number'      => $item['batch_number'] ?? ('GRN-' . now()->format('Ymd')),
                    'purchase_date'     => $data['received_date'],
                    'cost_price'        => $item['unit_cost'],
                    'selling_price'     => $item['selling_price'] ?? $product->current_price ?: $item['unit_cost'] * 1.2,
                    'quantity'          => $item['qty_received'],
                    'original_quantity' => $item['qty_received'],
                    'supplier'          => Supplier::find($data['supplier_id'])?->name,
                    'expiry_date'       => $item['expiry_date'] ?? null,
                    'is_current'        => true,
                ]);

                GrnItem::create([
                    'grn_id'                  => $grn->id,
                    'purchase_order_item_id'  => $item['purchase_order_item_id'] ?? null,
                    'product_id'              => $item['product_id'],
                    'product_batch_id'        => $batch->id,
                    'qty_received'            => $item['qty_received'],
                    'unit_cost'               => $item['unit_cost'],
                    'selling_price'           => $item['selling_price'] ?? $batch->selling_price,
                    'line_total'              => round($item['qty_received'] * $item['unit_cost'], 2),
                    'batch_number'            => $batch->batch_number,
                    'expiry_date'             => $item['expiry_date'] ?? null,
                ]);

                // Update PO item qty_received if linked
                if (!empty($item['purchase_order_item_id'])) {
                    $poItem = PurchaseOrderItem::find($item['purchase_order_item_id']);
                    if ($poItem) {
                        $poItem->increment('qty_received', $item['qty_received']);
                    }
                }
            }

            // Update PO status if provided
            if ($grn->purchase_order_id) {
                $po = PurchaseOrder::with('items')->find($grn->purchase_order_id);
                if ($po) {
                    $allReceived = $po->items->every(fn($i) => $i->qty_received >= $i->qty_ordered);
                    $anyReceived = $po->items->some(fn($i) => $i->qty_received > 0);
                    $po->update([
                        'status' => $allReceived ? 'received' : ($anyReceived ? 'partial' : $po->status),
                        'received_at' => $allReceived ? now() : $po->received_at,
                    ]);
                }
            }

            return redirect()->route('grn.show', $grn)
                ->with('success', "GRN {$grn->grn_number} recorded. Stock updated.");
        });
    }

    public function show(Grn $grn)
    {
        $grn->load(['supplier', 'purchaseOrder', 'items.product', 'items.batch', 'purchaseReturns']);
        $settings = Setting::getAllAsArray();
        return view('grn.show', compact('grn', 'settings'));
    }

    public function print(Grn $grn)
    {
        $grn->load(['supplier', 'purchaseOrder', 'items.product']);
        $settings = Setting::getAllAsArray();
        return view('grn.print', compact('grn', 'settings'));
    }
}
