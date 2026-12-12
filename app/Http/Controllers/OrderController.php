<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::with(['customer','payments'])
            ->when($request->search, fn($q,$s) =>
                $q->where('order_number','like',"%{$s}%")
                  ->orWhere('customer_name','like',"%{$s}%"))
            ->when($request->status, fn($q,$s) => $q->where('status', $s))
            ->when($request->date_from, fn($q,$d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->date_to,   fn($q,$d) => $q->whereDate('created_at', '<=', $d))
            ->orderByDesc('created_at')
            ->paginate(20)->withQueryString();

        return view('orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        $order->load(['customer','items.product','payments','returns.items']);
        return view('orders.show', compact('order'));
    }

    /** Why an invoice cannot be edited, or null when it can. */
    private function editBlocker(Order $order): ?string
    {
        if (!in_array($order->status, ['pending', 'completed'])) {
            return 'Only pending or completed invoices can be edited.';
        }
        if ($order->returns()->exists()) {
            return 'This invoice has returns, so it can no longer be edited.';
        }
        return null;
    }

    public function edit(Order $order)
    {
        if ($reason = $this->editBlocker($order)) {
            return redirect()->route('orders.show', $order)->with('error', $reason);
        }

        $order->load(['items', 'payments']);
        $customers = Customer::where('is_active', true)->orderBy('name')->get(['id', 'name', 'phone']);

        $products = Product::with(['batches' => fn ($q) => $q->where('quantity', '>', 0)->orderByDesc('is_current')->orderByDesc('created_at')])
            ->where('is_active', true)->orderBy('name')->get()
            ->map(fn (Product $p) => [
                'id'         => $p->id,
                'name'       => $p->name,
                'sku'        => $p->sku,
                'is_service' => (bool) $p->is_service,
                'price'      => (float) ($p->is_service ? $p->service_price : ($p->batches->first()?->selling_price ?? 0)),
                'stock'      => $p->is_service ? null : (int) $p->batches->sum('quantity'),
            ])->values();

        return view('orders.edit', compact('order', 'customers', 'products'));
    }

    /**
     * Save changes to an invoice: customer, notes, lines, prices, discounts.
     * Stock is moved by the difference, totals and tax are worked out again,
     * payments already taken stay, and the status follows what is still owed.
     */
    public function update(Request $request, Order $order)
    {
        $request->validate([
            'customer_id'             => 'nullable|exists:customers,id',
            'customer_name'           => 'nullable|string|max:255',
            'notes'                   => 'nullable|string|max:2000',
            'cart_discount'           => 'nullable|numeric|min:0',
            'items'                   => 'required|array|min:1',
            'items.*.id'              => 'nullable|integer',
            'items.*.product_id'      => 'required|exists:products,id',
            'items.*.product_name'    => 'required|string|max:255',
            'items.*.quantity'        => 'required|integer|min:1',
            'items.*.unit_price'      => 'required|numeric|min:0',
            'items.*.discount_amount' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $order) {
            $order = Order::with('items')->lockForUpdate()->findOrFail($order->id);
            if ($reason = $this->editBlocker($order)) {
                throw ValidationException::withMessages(['items' => $reason]);
            }

            // Keep the tax rate the invoice was made with.
            $oldTaxable = $order->subtotal - $order->item_discounts - $order->cart_discount - $order->promotion_discount;
            $taxRate    = ($order->tax > 0 && $oldTaxable > 0) ? $order->tax / $oldTaxable : 0;
            $oldTotal   = $order->total;
            $oldCustomer= $order->customer_id ? Customer::find($order->customer_id) : null;

            $existing = $order->items->keyBy('id');
            $kept     = [];
            $subtotal = $itemDiscounts = $promotionDiscount = 0;

            foreach ($request->items as $i => $line) {
                $qty   = (int) $line['quantity'];
                $price = round((float) $line['unit_price'], 2);
                $disc  = round((float) ($line['discount_amount'] ?? 0), 2);
                $item  = !empty($line['id']) ? $existing->get((int) $line['id']) : null;
                $promo = $item ? (float) $item->promotion_discount : 0;

                if ($disc + $promo > $price) {
                    throw ValidationException::withMessages(["items.$i.discount_amount" => 'Discount on '.$line['product_name'].' is more than its price.']);
                }

                // Extra lines for stock that has to come from other batches.
                $addLine = function (Product $product, int $q, ?ProductBatch $batch, float $promo) use ($order, $line, $price, $disc, &$kept) {
                    $kept[] = OrderItem::create([
                        'order_id'           => $order->id,
                        'product_id'         => $product->id,
                        'batch_id'           => $batch?->id,
                        'product_name'       => $line['product_name'],
                        'product_sku'        => $product->sku,
                        'quantity'           => $q,
                        'unit_price'         => $price,
                        'unit_cost'          => $batch ? $batch->cost_price : $product->service_cost,
                        'discount_amount'    => $disc,
                        'promotion_discount' => $promo,
                        'line_total'         => round(($price - $disc - $promo) * $q, 2),
                    ])->id;
                };

                if ($item) {
                    // Existing line: product stays, stock moves by the change in quantity.
                    $delta   = $qty - $item->quantity;
                    $ownQty  = $qty;
                    if ($delta < 0 && $item->batch_id) {
                        $this->moveStock($item->batch_id, -$delta, $item->product_name);
                    } elseif ($delta > 0 && $item->batch_id) {
                        // Take from this line's batch first; anything more becomes extra lines.
                        $product = Product::findOrFail($item->product_id);
                        $ownQty  = $item->quantity;
                        foreach ($this->takeStock($product, $delta, $item->batch_id, $i) as [$batch, $take]) {
                            if ((int) $batch->id === (int) $item->batch_id) {
                                $ownQty += $take;
                            } else {
                                $addLine($product, $take, $batch, $promo);
                            }
                        }
                    }
                    $item->update([
                        'product_name'    => $line['product_name'],
                        'quantity'        => $ownQty,
                        'unit_price'      => $price,
                        'discount_amount' => $disc,
                        'line_total'      => round(($price - $disc - $promo) * $ownQty, 2),
                    ]);
                    $kept[] = $item->id;
                } else {
                    $product = Product::findOrFail($line['product_id']);
                    if ($product->is_service) {
                        $addLine($product, $qty, null, 0);
                    } else {
                        foreach ($this->takeStock($product, $qty, null, $i) as [$batch, $take]) {
                            $addLine($product, $take, $batch, 0);
                        }
                    }
                }

                $subtotal          += $price * $qty;
                $itemDiscounts     += $disc * $qty;
                $promotionDiscount += $promo * $qty;
            }

            // Lines taken off the invoice: put their stock back.
            foreach ($existing as $id => $item) {
                if (!in_array($id, $kept)) {
                    if ($item->batch_id) {
                        $this->moveStock($item->batch_id, $item->quantity, $item->product_name);
                    }
                    $item->delete();
                }
            }

            $cartDiscount = round((float) ($request->cart_discount ?? 0), 2);
            $taxable      = $subtotal - $itemDiscounts - $promotionDiscount - $cartDiscount;
            if ($taxable < 0) {
                throw ValidationException::withMessages(['cart_discount' => 'Discounts are more than the invoice subtotal.']);
            }
            $tax   = round($taxable * $taxRate, 2);
            $total = round($taxable + $tax, 2);
            $paid  = round($order->amount_paid, 2);

            $customer = $request->customer_id ? Customer::find($request->customer_id) : null;

            $order->update([
                'customer_id'        => $customer?->id,
                'customer_name'      => $customer?->name ?? ($request->customer_name ?: null),
                'subtotal'           => round($subtotal, 2),
                'item_discounts'     => round($itemDiscounts, 2),
                'cart_discount'      => $cartDiscount,
                'promotion_discount' => round($promotionDiscount, 2),
                'tax'                => $tax,
                'total'              => $total,
                'change_given'       => round(max(0, $paid - $total), 2),
                'status'             => $paid >= $total ? 'completed' : 'pending',
                'notes'              => $request->notes,
                'edited_at'          => now(),
                'edited_by'          => auth()->user()?->name,
            ]);

            // Customer totals and loyalty: take off the old invoice, add the new one.
            $rate = (float) Setting::get('loyalty_points_rate', 1);
            if ($oldCustomer) {
                $oldCustomer->update([
                    'total_spent'    => max(0, $oldCustomer->total_spent - $oldTotal),
                    'total_orders'   => max(0, $oldCustomer->total_orders - 1),
                    'loyalty_points' => max(0, $oldCustomer->loyalty_points - floor($oldTotal * $rate)),
                ]);
            }
            if ($customer) {
                $customer->refresh();
                $customer->increment('total_spent', $total);
                $customer->increment('total_orders');
                $customer->increment('loyalty_points', floor($total * $rate));
            }
            $oldCustomer?->refresh()->updateTier();
            if ($customer && $customer->id !== $oldCustomer?->id) {
                $customer->refresh()->updateTier();
            }
        });

        return redirect()->route('orders.show', $order)->with('success', 'Invoice '.$order->order_number.' updated.');
    }

    /**
     * Take stock for a product, from the preferred batch first and then the
     * others (current first, oldest first). Returns [[batch, qty taken], ...].
     */
    private function takeStock(Product $product, int $qty, ?int $preferBatchId, int $lineIndex): array
    {
        $batches = ProductBatch::where('product_id', $product->id)
            ->where('quantity', '>', 0)
            ->orderByRaw('id = ? desc', [(int) $preferBatchId])
            ->orderByDesc('is_current')
            ->orderBy('created_at')
            ->lockForUpdate()
            ->get();

        if ($batches->sum('quantity') < $qty) {
            throw ValidationException::withMessages(["items.$lineIndex.quantity" =>
                "Not enough stock for {$product->name} (only {$batches->sum('quantity')} more available)."]);
        }

        $taken = [];
        foreach ($batches as $batch) {
            if ($qty <= 0) {
                break;
            }
            $take = min($qty, $batch->quantity);
            $batch->quantity -= $take;
            if ($batch->quantity <= 0) {
                $batch->is_current = false;
            }
            $batch->save();
            $taken[] = [$batch, $take];
            $qty -= $take;
        }
        return $taken;
    }

    /** Add (positive) or take (negative) stock on a batch. */
    private function moveStock(int $batchId, int $change, string $name): void
    {
        $batch = ProductBatch::lockForUpdate()->find($batchId);
        if (!$batch) {
            return;
        }
        if ($change < 0 && $batch->quantity < -$change) {
            throw ValidationException::withMessages(['items' => "Not enough stock for {$name} (only {$batch->quantity} left)."]);
        }
        $batch->quantity += $change;
        if ($batch->quantity > 0 && $change > 0) {
            $batch->is_current = true;
        } elseif ($batch->quantity <= 0) {
            $batch->is_current = false;
        }
        $batch->save();
    }

    /** Record a payment against a pending (unpaid / part-paid) order. */
    public function addPayment(Request $request, Order $order)
    {
        abort_unless($order->status === 'pending', 422, 'Only pending orders can take a payment.');

        $data = $request->validate([
            'method'    => 'required|in:cash,card,digital_wallet,bank_transfer',
            'amount'    => 'required|numeric|min:0.01',
            'reference' => 'nullable|string|max:100',
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($order, $data) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $order->payments()->create($data);

            $paid = round($order->amount_paid + $data['amount'], 2);
            $order->update([
                'amount_paid'  => $paid,
                'change_given' => round(max(0, $paid - $order->total), 2),
                'status'       => $paid >= round($order->total, 2) ? 'completed' : 'pending',
            ]);
        });

        $order->refresh();
        return back()->with('success', $order->status === 'completed'
            ? 'Payment recorded. The invoice is now fully paid.'
            : 'Payment recorded. Balance due: '.number_format($order->balance_due, 2));
    }

    /** Printable A4 invoice (opens in the browser). */
    public function invoice(Order $order)
    {
        return view('orders.invoice', $this->invoiceData($order) + ['forPdf' => false]);
    }

    /** Same invoice as a downloadable PDF. */
    public function invoicePdf(Order $order)
    {
        $pdf = Pdf::loadView('orders.invoice', $this->invoiceData($order) + ['forPdf' => true])
            ->setPaper('a4');

        return $pdf->download('Invoice-'.$order->order_number.'.pdf');
    }

    private function invoiceData(Order $order): array
    {
        $order->load(['customer', 'items.product', 'payments']);
        $settings = Setting::getAllAsArray();

        // Embed the logo so it renders the same in the browser and in the PDF.
        $logo = null;
        if (!empty($settings['logo_path'])) {
            $path = storage_path('app/public/'.$settings['logo_path']);
            if (is_file($path)) {
                $mime = mime_content_type($path) ?: 'image/png';
                $logo = 'data:'.$mime.';base64,'.base64_encode(file_get_contents($path));
            }
        }

        if (!$logo && str_starts_with($settings['shop_name'] ?? '', 'RBL')) {
            $logo = 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('images/rbl-logo.png')));
        }

        return compact('order', 'settings', 'logo');
    }
}
