@extends('layouts.app')
@section('title', 'Order '.$order->order_number)
@section('page_title','🧾 Order Detail')
@section('page_subtitle', $order->order_number)

@section('header_actions')
@if(auth()->user()?->isManager() && in_array($order->status, ['pending','completed']) && $order->returns->isEmpty())
<a href="{{ route('orders.edit', $order) }}" class="btn-outline">✏️ Edit Invoice</a>
@endif
<a href="{{ route('orders.invoice', $order) }}" target="_blank" class="btn-crystal">📄 Invoice</a>
<a href="{{ route('orders.invoice.pdf', $order) }}" class="btn-outline">⬇️ PDF</a>
@if($order->status === 'completed' || $order->status === 'partial_refund')
<a href="{{ route('returns.create', ['order_id' => $order->id]) }}" class="btn-warning">🔄 Return Items</a>
@endif
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

    {{-- Order Details --}}
    <div class="lg:col-span-2 space-y-4">
        <div class="glass-card p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-sm" style="color:var(--text-primary)">📋 Order Info</h3>
                {!! $order->status_badge !!}
            </div>
            <div class="grid grid-cols-2 gap-3 text-sm">
                <div><span style="color:var(--text-muted)">Order #:</span> <span class="font-mono font-bold">{{ $order->order_number }}</span></div>
                <div><span style="color:var(--text-muted)">Date:</span> {{ $order->created_at->format('d M Y H:i') }}</div>
                <div><span style="color:var(--text-muted)">Customer:</span> {{ $order->customer_name ?? 'Walk-in' }}</div>
                <div><span style="color:var(--text-muted)">Cashier:</span> {{ $order->cashier_name ?? '—' }}</div>
                @if($order->edited_at)
                <div class="col-span-2 text-xs" style="color:var(--text-muted)">✏️ Last edited {{ $order->edited_at->format('d M Y H:i') }}{{ $order->edited_by ? ' by '.$order->edited_by : '' }}</div>
                @endif
            </div>
            @if($order->notes)
            <div class="p-3 rounded-xl text-sm" style="background:rgb(var(--brand-500) / 0.05);color:var(--text-muted)">
                📝 {{ $order->notes }}
            </div>
            @endif
        </div>

        <div class="glass-card overflow-hidden">
            <div class="px-5 py-4 border-b" style="border-color:var(--border)"><h3 class="font-bold text-sm" style="color:var(--text-primary)">🛒 Items</h3></div>
            <table class="data-table">
                <thead><tr><th>Product</th><th>Qty</th><th>Unit Price</th><th>Discount</th><th>Line Total</th><th>Returned</th></tr></thead>
                <tbody>
                    @foreach($order->items as $item)
                    <tr>
                        <td><div><p class="font-semibold text-sm">{{ $item->product_name }}</p><p class="text-xs" style="color:var(--text-muted)">{{ $item->product_sku }}</p></div></td>
                        <td class="text-center">{{ $item->quantity }}</td>
                        <td>{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($item->unit_price, 2) }}</td>
                        <td class="text-rose-500">{{ $item->discount_amount > 0 ? '− '.($settings['currency_symbol'] ?? 'Rs.').number_format($item->discount_amount, 2) : '—' }}</td>
                        <td class="font-bold text-crystal-600 dark:text-crystal-400">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($item->line_total, 2) }}</td>
                        <td>
                            @if($item->returned_quantity > 0)
                            <span class="badge badge-warning">{{ $item->returned_quantity }} returned</span>
                            @else<span style="color:var(--text-muted)">—</span>@endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Totals & Payments --}}
    <div class="space-y-4">
        <div class="glass-card p-5 space-y-2">
            <h3 class="font-bold text-sm mb-3" style="color:var(--text-primary)">💰 Totals</h3>
            @foreach([['Subtotal','subtotal'],['Item Discounts','item_discounts'],['Cart Discount','cart_discount'],['Promotion','promotion_discount'],['Tax','tax']] as [$label,$col])
            @if($order->$col != 0)
            <div class="flex justify-between text-sm"><span style="color:var(--text-muted)">{{ $label }}</span><span>{{ in_array($col,['item_discounts','cart_discount','promotion_discount']) ? '− ' : '' }}{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($order->$col, 2) }}</span></div>
            @endif
            @endforeach
            <div class="flex justify-between font-bold text-base border-t pt-2" style="border-color:var(--border);">
                <span style="color:var(--text-primary)">Total</span>
                <span class="text-crystal-600 dark:text-crystal-400">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($order->total, 2) }}</span>
            </div>
            <div class="flex justify-between text-sm"><span style="color:var(--text-muted)">Paid</span><span class="text-emerald-500 font-bold">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($order->amount_paid, 2) }}</span></div>
            @if($order->change_given > 0)
            <div class="flex justify-between text-sm"><span style="color:var(--text-muted)">Change</span><span>{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($order->change_given, 2) }}</span></div>
            @endif
            @if($order->balance_due > 0)
            <div class="flex justify-between text-sm font-bold"><span class="text-amber-600">Balance Due</span><span class="text-amber-600">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($order->balance_due, 2) }}</span></div>
            @endif
        </div>

        @if($order->status === 'pending')
        <div class="glass-card p-5">
            <h3 class="font-bold text-sm mb-3" style="color:var(--text-primary)">⏳ Record Payment</h3>
            <form method="POST" action="{{ route('orders.payments.store', $order) }}" class="space-y-3">
                @csrf
                <select name="method" class="input-crystal py-2" required>
                    <option value="cash">💵 Cash</option>
                    <option value="card">💳 Card</option>
                    <option value="digital_wallet">📱 Wallet</option>
                    <option value="bank_transfer">🏦 Bank Transfer</option>
                </select>
                <input type="number" name="amount" step="0.01" min="0.01" value="{{ number_format($order->balance_due, 2, '.', '') }}" class="input-crystal py-2" required>
                <input type="text" name="reference" maxlength="100" placeholder="Reference (optional)" class="input-crystal py-2">
                @error('amount')<p class="text-xs text-rose-500">{{ $message }}</p>@enderror
                <button type="submit" class="btn-success w-full">✅ Record Payment</button>
            </form>
        </div>
        @endif

        <div class="glass-card p-5">
            <h3 class="font-bold text-sm mb-3" style="color:var(--text-primary)">💳 Payments</h3>
            <div class="space-y-2">
                @foreach($order->payments as $pmt)
                <div class="flex justify-between items-center p-2.5 rounded-xl" style="background:rgb(var(--brand-500) / 0.05);border:1px solid var(--border);">
                    <span class="text-sm">{{ $pmt->method_icon }} {{ $pmt->method_label }}</span>
                    <span class="font-bold">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($pmt->amount, 2) }}</span>
                </div>
                @endforeach
                @if($order->payments->isEmpty())
                <p class="text-sm" style="color:var(--text-muted)">No payments yet.</p>
                @endif
            </div>
        </div>

        @if($order->returns->isNotEmpty())
        <div class="glass-card p-5">
            <h3 class="font-bold text-sm mb-3" style="color:var(--text-primary)">🔄 Returns</h3>
            @foreach($order->returns as $ret)
            <a href="{{ route('returns.show', $ret) }}" class="block p-2.5 rounded-xl hover:opacity-80 mb-2" style="background:rgb(var(--warning) / 0.06);border:1px solid rgb(var(--warning) / 0.2);">
                <p class="font-bold text-xs text-amber-600">{{ $ret->return_number }}</p>
                <p class="text-xs" style="color:var(--text-muted)">{{ $ret->created_at->format('d M Y') }} · {{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($ret->refund_amount, 2) }}</p>
            </a>
            @endforeach
        </div>
        @endif
    </div>
</div>
@endsection
