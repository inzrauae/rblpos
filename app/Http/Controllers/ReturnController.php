<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ReturnOrder;
use App\Models\ReturnItem;
use App\Models\ReturnPayment;
use App\Models\ProductBatch;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReturnController extends Controller
{
    public function index(Request $request)
    {
        $returns = ReturnOrder::with(['order','customer','items','payments'])
            ->when($request->search, fn($q,$s) =>
                $q->where('return_number','like',"%{$s}%")
                  ->orWhere('order_number','like',"%{$s}%"))
            ->when($request->status, fn($q,$s) => $q->where('status', $s))
            ->orderByDesc('created_at')
            ->paginate(15)->withQueryString();

        return view('returns.index', compact('returns'));
    }

    public function create(Request $request)
    {
        $order = null;
        if ($request->order_number) {
            $order = Order::with(['items.product','items.batch','customer','payments'])
                ->where('order_number', $request->order_number)
                ->whereIn('status', ['completed','partial_refund'])
                ->first();
        }
        return view('returns.create', compact('order'));
    }

    public function searchOrder(Request $request)
    {
        $query = $request->get('order_number', $request->get('query', ''));
        $order = Order::with(['items.product','items.batch','customer','payments'])
            ->where(fn($q) =>
                $q->where('order_number','like',"%{$query}%")
                  ->orWhereHas('customer', fn($q2) => $q2->where('name','like',"%{$query}%"))
            )
            ->whereIn('status', ['completed','partial_refund'])
            ->orderByDesc('created_at')
            ->first();

        if (!$order) return response()->json(['error' => 'Order not found'], 404);

        $items = $order->items->map(fn($item) => [
            'id'                   => $item->id,
            'product_name'         => $item->product_name,
            'quantity'             => $item->quantity,
            'returnable_quantity'  => $item->returnable_quantity,
            'unit_price'           => $item->unit_price,
            'line_total'           => $item->line_total,
            'product_id'           => $item->product_id,
            'batch_id'             => $item->batch_id,
        ]);

        return response()->json([
            'order' => [
                'id'            => $order->id,
                'order_number'  => $order->order_number,
                'customer_name' => $order->customer_name,
                'total'         => $order->total,
                'created_at'    => $order->created_at->format('d M Y H:i'),
                'status'        => $order->status,
            ],
            'items' => $items,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'order_id'                        => 'required|exists:orders,id',
            'reason'                          => 'required|string',
            'items'                           => 'required|array|min:1',
            'items.*.order_item_id'           => 'required|exists:order_items,id',
            'items.*.quantity'                => 'required|integer|min:1',
            'items.*.condition'               => 'required|in:good,damaged,defective',
            'items.*.disposition'             => 'required|in:restock,damaged_stock,dispose,vendor_return',
            'refund_payments'                 => 'required|array|min:1',
            'refund_payments.*.method'        => 'required|in:cash,card,digital_wallet,bank_transfer,store_credit',
            'refund_payments.*.amount'        => 'required|numeric|min:0.01',
        ]);

        return DB::transaction(function () use ($request) {
            $order    = Order::with(['items','customer'])->findOrFail($request->order_id);
            $subtotal = 0;

            $returnData = [];
            foreach ($request->items as $item) {
                $orderItem = OrderItem::findOrFail($item['order_item_id']);
                $qty       = (int) $item['quantity'];

                if ($qty > $orderItem->returnable_quantity) {
                    throw new \Exception("Return quantity exceeds returnable for {$orderItem->product_name}");
                }

                $refundAmount = ($orderItem->line_total / $orderItem->quantity) * $qty;
                $subtotal    += $refundAmount;

                $returnData[] = array_merge($item, [
                    'product_id'   => $orderItem->product_id,
                    'batch_id'     => $orderItem->batch_id,
                    'product_name' => $orderItem->product_name,
                    'unit_price'   => $orderItem->unit_price,
                    'refund_amount'=> round($refundAmount, 2),
                ]);
            }

            $refundTotal = collect($request->refund_payments)->sum('amount');

            $returnOrder = ReturnOrder::create([
                'return_number' => $this->generateReturnNumber(),
                'order_id'      => $order->id,
                'order_number'  => $order->order_number,
                'customer_id'   => $order->customer_id,
                'customer_name' => $order->customer_name,
                'subtotal'      => round($subtotal, 2),
                'refund_amount' => round($refundTotal, 2),
                'reason'        => $request->reason,
                'notes'         => $request->notes,
                'status'        => 'completed',
                'processed_by'  => auth()->user()?->name ?? 'Staff',
            ]);

            foreach ($returnData as $item) {
                ReturnItem::create(array_merge($item, ['return_order_id' => $returnOrder->id]));

                // Update returned_quantity on order item
                $orderItem = OrderItem::find($item['order_item_id']);
                $orderItem->increment('returned_quantity', $item['quantity']);

                // Restock if disposition = restock
                if ($item['disposition'] === 'restock' && !empty($item['batch_id'])) {
                    ProductBatch::where('id', $item['batch_id'])
                        ->increment('quantity', $item['quantity']);
                    ProductBatch::where('id', $item['batch_id'])
                        ->update(['is_current' => true]);
                }
            }

            foreach ($request->refund_payments as $payment) {
                ReturnPayment::create([
                    'return_order_id' => $returnOrder->id,
                    'method'          => $payment['method'],
                    'amount'          => $payment['amount'],
                    'reference'       => $payment['reference'] ?? null,
                ]);
            }

            // Update order status
            $allReturned = $order->items->every(fn($i) => $i->fresh()->returned_quantity >= $i->quantity);
            $order->update(['status' => $allReturned ? 'refunded' : 'partial_refund']);

            // Deduct loyalty points if customer
            if ($order->customer) {
                $loyaltyRate   = (float) \App\Models\Setting::get('loyalty_points_rate', 1);
                $pointsToDeduct = floor($refundTotal * $loyaltyRate);
                $order->customer->decrement('loyalty_points', min($pointsToDeduct, $order->customer->loyalty_points));
                $order->customer->decrement('total_spent', min($refundTotal, $order->customer->total_spent));
                $order->customer->updateTier();
            }

            return redirect()->route('returns.show', $returnOrder)
                ->with('success', "✅ Return {$returnOrder->return_number} processed successfully!");
        });
    }

    public function show(ReturnOrder $return)
    {
        $return->load(['order','customer','items.product','payments']);
        return view('returns.show', compact('return'));
    }

    private function generateReturnNumber(): string
    {
        $date = now()->format('Ymd');
        $last = ReturnOrder::whereDate('created_at', now())->count() + 1;
        return 'RTN-' . $date . '-' . str_pad($last, 4, '0', STR_PAD_LEFT);
    }
}
