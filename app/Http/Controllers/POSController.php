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
use App\Services\PromotionCalculator;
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
            ->where(fn($q) => $q->whereNull('max_usage')->orWhereColumn('usage_count', '<', 'max_usage'))
            ->whereIn('type', ['percentage', 'fixed_amount', 'buy_x_get_y', 'category_discount', 'min_purchase'])
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'type', 'value', 'min_purchase_amount', 'buy_quantity', 'get_quantity']);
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

    /** What a promotion would take off the current cart (POS preview). */
    public function previewPromotion(Request $request)
    {
        $request->validate([
            'promotion_id'       => 'required|integer',
            'customer_id'        => 'nullable|integer',
            'items'              => 'array',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_amount' => 'nullable|numeric|min:0',
        ]);

        return response()->json(PromotionCalculator::apply(
            Promotion::find($request->promotion_id),
            $request->input('items', []),
            $request->customer_id ? Customer::find($request->customer_id) : null,
        ));
    }

    public function placeOrder(Request $request)
    {
        $request->validate([
            'items'         => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.batch_id'   => 'nullable|exists:product_batches,id',
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_amount'    => 'nullable|numeric|min:0',
            'items.*.promotion_discount' => 'nullable|numeric|min:0',
            'cart_discount' => 'nullable|numeric|min:0',
            'customer_id'   => 'nullable|exists:customers,id',
            'promotion_id'  => 'nullable|exists:promotions,id',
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
            $cartDiscount     = round((float) ($request->cart_discount ?? 0), 2);

            // Promotion discounts are always worked out here, never taken from the browser.
            $items     = array_values($request->items);
            $promotion = null;
            if ($request->promotion_id) {
                $promotion = Promotion::lockForUpdate()->find($request->promotion_id);
                $result    = PromotionCalculator::apply(
                    $promotion, $items,
                    $request->customer_id ? Customer::find($request->customer_id) : null,
                );
                if (!$result['ok']) {
                    throw ValidationException::withMessages(['promotion_id' => $result['message']]);
                }
            }
            foreach ($items as $i => $item) {
                $items[$i]['promotion_discount'] = $promotion ? ($result['discounts'][$i] ?? 0) : 0;
            }

            foreach ($items as $i => $item) {
                $qty      = (int) $item['quantity'];
                $price    = (float) $item['unit_price'];
                $disc     = (float) ($item['discount_amount'] ?? 0);
                $promDisc = (float) ($item['promotion_discount'] ?? 0);
                if ($disc + $promDisc > $price + 0.001) {
                    throw ValidationException::withMessages(["items.$i.discount_amount" => 'A discount is more than the item price.']);
                }
                $subtotal       += $price * $qty;
                $itemDiscounts  += $disc * $qty;
                $promotionDiscount += $promDisc * $qty;
            }

            $taxableAmount = $subtotal - $itemDiscounts - $cartDiscount - $promotionDiscount;
            if ($taxableAmount < -0.001) {
                throw ValidationException::withMessages(['cart_discount' => 'Discounts are more than the cart subtotal.']);
            }
            $taxableAmount = max(0, $taxableAmount);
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
                'promotion_id'       => $promotion?->id,
            ]);

            // Order items + deduct stock (services have no stock). A product line
            // takes stock from the chosen batch first, then from the product's
            // other batches, with one order line per batch used.
            foreach ($items as $item) {
                $product = Product::findOrFail($item['product_id']);
                $qty     = (int) $item['quantity'];
                $price   = (float) $item['unit_price'];
                $disc    = (float) ($item['discount_amount'] ?? 0);
                $promo   = (float) ($item['promotion_discount'] ?? 0);

                $line = fn (int $q, $batch, $cost) => OrderItem::create([
                    'order_id'           => $order->id,
                    'product_id'         => $product->id,
                    'batch_id'           => $batch?->id,
                    'product_name'       => $item['product_name'] ?? $product->name,
                    'product_sku'        => $item['product_sku'] ?? $product->sku,
                    'quantity'           => $q,
                    'unit_price'         => $price,
                    'unit_cost'          => $cost,
                    'discount_amount'    => $disc,
                    'promotion_discount' => $promo,
                    'line_total'         => round(($price - $disc - $promo) * $q, 2),
                ]);

                if ($product->is_service) {
                    $line($qty, null, $product->service_cost);
                    continue;
                }

                $batches = \App\Models\ProductBatch::where('product_id', $product->id)
                    ->where('quantity', '>', 0)
                    ->orderByRaw('id = ? desc', [(int) ($item['batch_id'] ?? 0)])
                    ->orderByDesc('is_current')
                    ->orderBy('created_at')
                    ->lockForUpdate()
                    ->get();

                if ($batches->sum('quantity') < $qty) {
                    throw ValidationException::withMessages(['items' => "Insufficient stock for {$product->name} (only {$batches->sum('quantity')} left)."]);
                }

                $left = $qty;
                foreach ($batches as $batch) {
                    if ($left <= 0) {
                        break;
                    }
                    $take = min($left, $batch->quantity);
                    $line($take, $batch, $batch->cost_price);
                    $batch->quantity -= $take;
                    if ($batch->quantity <= 0) {
                        $batch->is_current = false;
                    }
                    $batch->save();
                    $left -= $take;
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
            $promotion?->increment('usage_count');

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
