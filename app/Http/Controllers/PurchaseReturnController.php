<?php

namespace App\Http\Controllers;

use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\ProductBatch;
use App\Models\Grn;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseReturnController extends Controller
{
    public function index(Request $request)
    {
        $query = PurchaseReturn::with(['supplier', 'grn'])
            ->when($request->search, fn($q, $s) =>
                $q->where(function($q2) use ($s) {
                    $q2->where('return_number', 'like', "%{$s}%")
                       ->orWhereHas('supplier', fn($sq) => $sq->where('name', 'like', "%{$s}%"));
                })
            )
            ->when($request->status, fn($q, $s) => $q->where('status', $s));

        $returns  = $query->orderByDesc('return_date')->paginate(20)->withQueryString();
        $settings = Setting::getAllAsArray();
        return view('purchase-returns.index', compact('returns', 'settings'));
    }

    public function create(Request $request)
    {
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $settings  = Setting::getAllAsArray();

        // Pre-load from a GRN if given
        $grn = null;
        if ($request->grn_id) {
            $grn = Grn::with(['supplier', 'items.product', 'items.batch'])->find($request->grn_id);
        }

        return view('purchase-returns.create', compact('suppliers', 'settings', 'grn'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id'        => 'required|exists:suppliers,id',
            'grn_id'             => 'nullable|exists:grns,id',
            'purchase_order_id'  => 'nullable|exists:purchase_orders,id',
            'return_date'        => 'required|date',
            'reason'             => 'required|string|max:200',
            'notes'              => 'nullable|string',
            'items'              => 'required|array|min:1',
            'items.*.product_id'       => 'required|exists:products,id',
            'items.*.product_batch_id' => 'nullable|exists:product_batches,id',
            'items.*.qty_returned'     => 'required|integer|min:1',
            'items.*.unit_cost'        => 'required|numeric|min:0',
            'items.*.reason'           => 'nullable|string|max:200',
        ]);

        return DB::transaction(function () use ($data) {
            $total = 0;
            foreach ($data['items'] as $item) {
                $total += $item['qty_returned'] * $item['unit_cost'];
            }

            $return = PurchaseReturn::create([
                'return_number'     => PurchaseReturn::generateReturnNumber(),
                'supplier_id'       => $data['supplier_id'],
                'grn_id'            => $data['grn_id'] ?? null,
                'purchase_order_id' => $data['purchase_order_id'] ?? null,
                'status'            => 'draft',
                'return_date'       => $data['return_date'],
                'reason'            => $data['reason'],
                'total'             => round($total, 2),
                'notes'             => $data['notes'] ?? null,
                'created_by'        => auth()->user()?->name,
            ]);

            foreach ($data['items'] as $item) {
                PurchaseReturnItem::create([
                    'purchase_return_id' => $return->id,
                    'product_id'         => $item['product_id'],
                    'product_batch_id'   => $item['product_batch_id'] ?? null,
                    'qty_returned'       => $item['qty_returned'],
                    'unit_cost'          => $item['unit_cost'],
                    'line_total'         => round($item['qty_returned'] * $item['unit_cost'], 2),
                    'reason'             => $item['reason'] ?? null,
                ]);

                // Deduct stock from the batch
                if (!empty($item['product_batch_id'])) {
                    $batch = ProductBatch::find($item['product_batch_id']);
                    if ($batch) {
                        $batch->decrement('quantity', $item['qty_returned']);
                    }
                }
            }

            return redirect()->route('purchase-returns.show', $return)
                ->with('success', "Purchase Return {$return->return_number} created. Stock deducted.");
        });
    }

    public function show(PurchaseReturn $purchaseReturn)
    {
        $purchaseReturn->load(['supplier', 'grn', 'purchaseOrder', 'items.product', 'items.batch']);
        $settings = Setting::getAllAsArray();
        return view('purchase-returns.show', compact('purchaseReturn', 'settings'));
    }

    public function updateStatus(Request $request, PurchaseReturn $purchaseReturn)
    {
        $data = $request->validate([
            'status' => 'required|in:draft,sent,credited,closed',
        ]);
        $purchaseReturn->update($data);
        return back()->with('success', 'Return status updated.');
    }

    public function print(PurchaseReturn $purchaseReturn)
    {
        $purchaseReturn->load(['supplier', 'grn', 'items.product']);
        $settings = Setting::getAllAsArray();
        return view('purchase-returns.print', compact('purchaseReturn', 'settings'));
    }
}
