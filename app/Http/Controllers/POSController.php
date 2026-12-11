<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\Promotion;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class POSController extends Controller
{
    public function index()
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $customers  = Customer::where('is_active', true)->orderBy('name')->get();
        $today      = now()->toDateString();
        $promotions = Promotion::where('is_active', true)
            ->where(fn($q) => $q->whereNull('start_date')->orWhereDate('start_date', '<=', $today))
            ->where(fn($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today))
            ->get();
        $settings   = Setting::getAllAsArray();
        $posMode    = $settings['pos_view_mode'] ?? 'visual';

        return view('pos.index', compact('categories','customers','promotions','settings','posMode'));
    }

    public function getProducts(Request $request)
    {
        $posMode = Setting::get('pos_view_mode', 'visual');

        $query = Product::with(['batches' => fn($q) => $q->where('is_current', true)->orderByDesc('created_at')])
            ->with('category')
            ->where('is_active', true);

        // In visual mode only show products marked show_in_pos
        if ($posMode === 'visual') {
            $query->where('show_in_pos', true);
        }

        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->search) {
            $search = $request->search;
            $query->where(fn($q) => $q->where('name','like',"%{$search}%")->orWhere('sku','like',"%{$search}%"));
        }

        $products = $query->get()->map(function ($p) {
            if ($p->is_service) {
                return [
                    'id'            => $p->id,
                    'name'          => $p->name,
                    'sku'           => $p->sku,
                    'category'      => $p->category->name,
                    'category_icon' => $p->category->icon ?? 'ph-hand-heart',
                    'batch_id'      => null,
                    'price'         => (float) $p->service_price,
                    'stock'         => null,
                    'is_service'    => true,
                    'unit'          => $p->unit,
                    'image'         => $p->image ? asset('storage/'.$p->image) : null,
                    'show_in_pos'   => $p->show_in_pos,
                ];
            }

            $batch = $p->batches->where('is_current', true)->where('quantity', '>', 0)->first()
                   ?? $p->batches->first();
            return [
                'id'            => $p->id,
                'is_service'    => false,
                'name'          => $p->name,
                'sku'           => $p->sku,
                'category'      => $p->category->name,
                'category_icon' => $p->category->icon ?? 'ph-cube',
                'batch_id'      => $batch?->id,
                'price'         => $batch?->selling_price ?? 0,
                'stock'         => $p->total_stock,
                'unit'          => $p->unit,
                'image'         => $p->image ? asset('storage/'.$p->image) : null,
                'show_in_pos'   => $p->show_in_pos,
            ];
        });

        return response()->json($products);
    }

    public function placeOrder(Request $request)
    {
        $request->validate([
            'items'         => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.batch_id'   => 'nullable|exists:product_batches,id',
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'pending'       => 'nullable|boolean',
            'payments'      => 'required_unless:pending,true|array',
            'payments.*.method' => 'required|in:cash,card,digital_wallet,bank_transfer',
            'payments.*.amount' => 'required|numeric|min:0.01',
        ]);

        // If two checkouts grab the same order number at the same moment, the
        // second insert hits the unique index; retry the whole sale with a new number.
        for ($attempt = 1; ; $attempt++) {
            try {
                return $this->saveSale($request);
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 5) {
                    throw $e;
                }
                usleep(random_int(20000, 120000));
            }
        }
    }

    private function saveSale(Request $request)
    {
        return DB::transaction(function () use ($request) {
            $taxRate    = (float) Setting::get('tax_rate', 0);
            $taxEnabled = Setting::get('tax_enabled', '0') === '1';

            $subtotal         = 0;
            $itemDiscounts    = 0;
            $promotionDiscount= 0;
            $cartDiscount     = (float) ($request->cart_discount ?? 0);

            foreach ($request->items as $item) {
                $qty      = $item['quantity'];
                $price    = $item['unit_price'];
                $disc     = $item['discount_amount'] ?? 0;
                $promDisc = $item['promotion_discount'] ?? 0;
                $subtotal       += $price * $qty;
                $itemDiscounts  += $disc * $qty;
                $promotionDiscount += $promDisc * $qty;
            }

            $taxableAmount = $subtotal - $itemDiscounts - $cartDiscount - $promotionDiscount;
            $tax           = $taxEnabled ? round($taxableAmount * ($taxRate / 100), 2) : 0;
            $total         = $taxableAmount + $tax;

            $amountPaid = collect($request->payments ?? [])->sum('amount');
            $change     = max(0, $amountPaid - $total);
            $isPending  = round($amountPaid, 2) < round($total, 2);

            // An unpaid or part-paid sale is only allowed when saved as pending.
            if ($isPending && !$request->boolean('pending')) {
                throw ValidationException::withMessages(['payments' => 'Payment is less than the total. Save it as pending instead.']);
            }

            $customer = $request->customer_id
                ? \App\Models\Customer::find($request->customer_id)
                : null;

            $order = Order::create([
                'order_number'       => $this->generateOrderNumber(),
                'customer_id'        => $customer?->id,
                'customer_name'      => $customer?->name ?? $request->customer_name,
                'subtotal'           => round($subtotal, 2),
                'item_discounts'     => round($itemDiscounts, 2),
                'cart_discount'      => round($cartDiscount, 2),
                'promotion_discount' => round($promotionDiscount, 2),
                'tax'                => $tax,
                'total'              => round($total, 2),
                'amount_paid'        => round($amountPaid, 2),
                'change_given'       => round($change, 2),
                'status'             => $isPending ? 'pending' : 'completed',
                'notes'              => $request->notes,
                'cashier_name'       => auth()->user()?->name ?? 'Cashier',
            ]);

            // Order items + deduct stock (services have no stock)
            foreach ($request->items as $item) {
                $product = Product::findOrFail($item['product_id']);
                $qty     = (int) $item['quantity'];
                $batch   = null;

                if (!$product->is_service) {
                    if (empty($item['batch_id'])) {
                        throw ValidationException::withMessages(['items' => "No stock batch for {$product->name}"]);
                    }
                    $batch = \App\Models\ProductBatch::where('product_id', $product->id)->findOrFail($item['batch_id']);
                    if ($batch->quantity < $qty) {
                        throw ValidationException::withMessages(['items' => "Insufficient stock for {$product->name}"]);
                    }
                }

                $lineTotal = ($item['unit_price'] * $qty)
                    - (($item['discount_amount'] ?? 0) * $qty)
                    - (($item['promotion_discount'] ?? 0) * $qty);

                OrderItem::create([
                    'order_id'           => $order->id,
                    'product_id'         => $item['product_id'],
                    'batch_id'           => $batch?->id,
                    'product_name'       => $item['product_name'] ?? $product->name,
                    'product_sku'        => $item['product_sku'] ?? $product->sku,
                    'quantity'           => $qty,
                    'unit_price'         => $item['unit_price'],
                    'unit_cost'          => $product->is_service ? $product->service_cost : $batch->cost_price,
                    'discount_amount'    => $item['discount_amount'] ?? 0,
                    'promotion_discount' => $item['promotion_discount'] ?? 0,
                    'line_total'         => round($lineTotal, 2),
                ]);

                if ($batch) {
                    $batch->decrement('quantity', $qty);
                    if ($batch->quantity <= 0) {
                        $batch->update(['is_current' => false]);
                    }
                }
            }

            // Payments
            foreach ($request->payments ?? [] as $payment) {
                OrderPayment::create([
                    'order_id'       => $order->id,
                    'method'         => $payment['method'],
                    'amount'         => $payment['amount'],
                    'reference'      => $payment['reference'] ?? null,
                    'card_last_four' => $payment['card_last_four'] ?? null,
                ]);
            }

            // Update customer stats & loyalty
            if ($customer) {
                $loyaltyRate = (float) Setting::get('loyalty_points_rate', 1);
                $pointsEarned = floor($total * $loyaltyRate);
                $customer->increment('total_spent', $total);
                $customer->increment('total_orders');
                $customer->increment('loyalty_points', $pointsEarned);
                $customer->updateTier();
            }

            // Update promotion usage
            if ($request->promotion_id) {
                Promotion::where('id', $request->promotion_id)->increment('usage_count');
            }

            return response()->json([
                'success'      => true,
                'order_id'     => $order->id,
                'order_number' => $order->order_number,
                'total'        => $order->total,
                'change'       => $order->change_given,
                'status'       => $order->status,
                'balance_due'  => round(max(0, $order->total - $order->amount_paid), 2),
            ]);
        });
    }

    public function getOrderReceipt(int $orderId)
    {
        $order    = Order::with(['items','payments','customer'])->findOrFail($orderId);
        $settings = Setting::getAllAsArray();
        return response()->json([
            'order'    => $order,
            'settings' => $settings,
        ]);
    }

    private function generateOrderNumber(): string
    {
        $base = 'ORD-' . now()->format('Ymd') . '-';

        // Continue from the highest number used today (not a count, which can
        // repeat after deletions), and skip any number already taken.
        $lastNumber = Order::where('order_number', 'like', $base . '%')
            ->orderByDesc('order_number')
            ->value('order_number');
        $next = $lastNumber ? ((int) substr($lastNumber, strlen($base))) + 1 : 1;

        do {
            $number = $base . str_pad($next++, 4, '0', STR_PAD_LEFT);
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
