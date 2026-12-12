@extends('layouts.app')
@section('title', 'Edit '.$order->order_number)
@section('page_title','✏️ Edit Invoice')
@section('page_subtitle', $order->order_number.' · '.$order->created_at->format('d M Y H:i'))

@section('header_actions')
<a href="{{ route('orders.show', $order) }}" class="btn-outline">← Back</a>
@endsection

@php
    $cur = $settings['currency_symbol'] ?? 'Rs.';
    $oldTaxable = $order->subtotal - $order->item_discounts - $order->cart_discount - $order->promotion_discount;
    $taxRate = ($order->tax > 0 && $oldTaxable > 0) ? $order->tax / $oldTaxable : 0;
    $lines = old('items', $order->items->map(fn ($i) => [
        'id'              => $i->id,
        'product_id'      => $i->product_id,
        'product_name'    => $i->product_name,
        'quantity'        => $i->quantity,
        'unit_price'      => number_format($i->unit_price, 2, '.', ''),
        'discount_amount' => number_format($i->discount_amount, 2, '.', ''),
    ])->values()->all());
    $promos = $order->items->mapWithKeys(fn ($i) => [$i->id => (float) $i->promotion_discount]);
    $lines = collect($lines)->map(fn ($l) => $l + ['promo' => (float) ($promos[$l['id'] ?? 0] ?? 0)])->values();
@endphp

@section('content')
<form method="POST" action="{{ route('orders.update', $order) }}"
      x-data="{
        products: @js($products),
        lines: @js($lines),
        cartDiscount: @js((float) old('cart_discount', $order->cart_discount)),
        taxRate: {{ $taxRate }},
        paid: {{ (float) $order->amount_paid }},
        pick: '',
        add() {
            const p = this.products.find(x => x.id == this.pick);
            if (!p) return;
            this.lines.push({ id: null, product_id: p.id, product_name: p.name, quantity: 1, unit_price: p.price.toFixed(2), discount_amount: '0.00', promo: 0 });
            this.pick = '';
        },
        lineTotal(l) { return Math.max(0, (+l.unit_price - (+l.discount_amount || 0) - l.promo) * (+l.quantity || 0)); },
        get subtotal() { return this.lines.reduce((s, l) => s + (+l.unit_price) * (+l.quantity || 0), 0); },
        get discounts() { return this.lines.reduce((s, l) => s + ((+l.discount_amount || 0) + l.promo) * (+l.quantity || 0), 0) + (+this.cartDiscount || 0); },
        get taxable() { return this.subtotal - this.discounts; },
        get tax() { return Math.round(this.taxable * this.taxRate * 100) / 100; },
        get total() { return this.taxable + this.tax; },
        money(v) { return @js($cur) + (+v).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
        stockOf(id) { const p = this.products.find(x => x.id == id); return p ? p.stock : null; },
      }">
    @csrf
    @method('PUT')

    @if($errors->any())
    <div class="glass-card p-3 mb-4 text-sm text-rose-500">
        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 space-y-4">
            <div class="glass-card p-5 space-y-3">
                <h3 class="font-bold text-sm" style="color:var(--text-primary)">👤 Customer</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1" style="color:var(--text-muted)">Saved customer</label>
                        <select name="customer_id" class="input-crystal py-2">
                            <option value="">— Walk-in / other —</option>
                            @foreach($customers as $c)
                            <option value="{{ $c->id }}" @selected(old('customer_id', $order->customer_id) == $c->id)>{{ $c->name }}{{ $c->phone ? ' · '.$c->phone : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1" style="color:var(--text-muted)">Or name on invoice</label>
                        <input type="text" name="customer_name" maxlength="255" value="{{ old('customer_name', $order->customer_id ? '' : $order->customer_name) }}" class="input-crystal py-2" placeholder="Used when no saved customer is chosen">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1" style="color:var(--text-muted)">Notes</label>
                    <textarea name="notes" rows="2" maxlength="2000" class="input-crystal py-2">{{ old('notes', $order->notes) }}</textarea>
                </div>
            </div>

            <div class="glass-card overflow-hidden">
                <div class="px-5 py-4 border-b flex flex-wrap gap-3 items-center justify-between" style="border-color:var(--border)">
                    <h3 class="font-bold text-sm" style="color:var(--text-primary)">🛒 Items</h3>
                    <div class="flex gap-2 items-center">
                        <select x-model="pick" class="input-crystal py-2 text-sm" style="min-width:240px">
                            <option value="">Add a product or service…</option>
                            <template x-for="p in products" :key="p.id">
                                <option :value="p.id" x-text="p.name + (p.is_service ? ' (service)' : ' · stock ' + p.stock) + ' · ' + money(p.price)"></option>
                            </template>
                        </select>
                        <button type="button" class="btn-crystal btn-sm" @click="add()" :disabled="!pick">+ Add</button>
                    </div>
                </div>
                <div class="overflow-x-auto">
                <table class="data-table">
                    <thead><tr><th>Description</th><th style="width:90px">Qty</th><th style="width:130px">Unit Price</th><th style="width:120px">Discount / unit</th><th class="text-right">Line Total</th><th></th></tr></thead>
                    <tbody>
                        <template x-for="(l, i) in lines" :key="i">
                            <tr>
                                <td>
                                    <input type="hidden" :name="`items[${i}][id]`" :value="l.id ?? ''">
                                    <input type="hidden" :name="`items[${i}][product_id]`" :value="l.product_id">
                                    <input type="text" :name="`items[${i}][product_name]`" x-model="l.product_name" maxlength="255" required class="input-crystal py-1.5 text-sm">
                                    <p class="text-[11px] mt-1" style="color:var(--text-muted)">
                                        <span x-show="!l.id" class="text-emerald-600">New line</span>
                                        <span x-show="l.promo > 0" x-text="'Promotion −' + money(l.promo) + ' / unit'"></span>
                                        <span x-show="!l.id && stockOf(l.product_id) !== null" x-text="' · in stock: ' + stockOf(l.product_id)"></span>
                                    </p>
                                </td>
                                <td><input type="number" :name="`items[${i}][quantity]`" x-model="l.quantity" min="1" step="1" required class="input-crystal py-1.5 text-sm"></td>
                                <td><input type="number" :name="`items[${i}][unit_price]`" x-model="l.unit_price" min="0" step="0.01" required class="input-crystal py-1.5 text-sm"></td>
                                <td><input type="number" :name="`items[${i}][discount_amount]`" x-model="l.discount_amount" min="0" step="0.01" class="input-crystal py-1.5 text-sm"></td>
                                <td class="text-right font-bold" x-text="money(lineTotal(l))"></td>
                                <td class="text-right">
                                    <button type="button" class="btn-outline btn-sm text-rose-500" @click="lines.splice(i, 1)" :disabled="lines.length === 1" title="Remove line">✕</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                </div>
                <p class="px-5 py-3 text-[11px]" style="color:var(--text-muted)">Changing quantities moves stock up or down. Removing a product line puts its stock back.</p>
            </div>
        </div>

        <div class="space-y-4">
            <div class="glass-card p-5 space-y-2">
                <h3 class="font-bold text-sm mb-3" style="color:var(--text-primary)">💰 New Totals</h3>
                <div class="flex justify-between text-sm"><span style="color:var(--text-muted)">Subtotal</span><span x-text="money(subtotal)"></span></div>
                <div class="flex justify-between items-center text-sm gap-3">
                    <span style="color:var(--text-muted)">Invoice discount</span>
                    <input type="number" name="cart_discount" x-model="cartDiscount" min="0" step="0.01" class="input-crystal py-1 text-sm text-right" style="max-width:120px">
                </div>
                <div class="flex justify-between text-sm"><span style="color:var(--text-muted)">All discounts</span><span class="text-rose-500" x-text="'− ' + money(discounts)"></span></div>
                <div class="flex justify-between text-sm" x-show="taxRate > 0"><span style="color:var(--text-muted)" x-text="'Tax (' + (taxRate * 100).toFixed(2) + '%)'"></span><span x-text="money(tax)"></span></div>
                <div class="flex justify-between font-bold text-base border-t pt-2" style="border-color:var(--border);">
                    <span style="color:var(--text-primary)">Total</span>
                    <span class="text-crystal-600 dark:text-crystal-400" x-text="money(total)"></span>
                </div>
                <div class="flex justify-between text-sm"><span style="color:var(--text-muted)">Already paid</span><span class="text-emerald-500 font-bold" x-text="money(paid)"></span></div>
                <div class="flex justify-between text-sm font-bold" x-show="total - paid > 0.004"><span class="text-amber-600">Balance due</span><span class="text-amber-600" x-text="money(total - paid)"></span></div>
                <div class="flex justify-between text-sm font-bold" x-show="paid - total > 0.004"><span class="text-sky-600">Overpaid (to refund)</span><span class="text-sky-600" x-text="money(paid - total)"></span></div>
                <p class="text-[11px]" style="color:var(--text-muted)" x-text="total - paid > 0.004 ? 'Will be saved as Pending until the balance is paid.' : 'Will be saved as Completed (fully paid).'"></p>
                <p class="text-xs text-rose-500" x-show="taxable < 0">Discounts are more than the subtotal.</p>
            </div>
            <button type="submit" class="btn-success w-full" :disabled="taxable < 0 || lines.length === 0">💾 Save Invoice</button>
            <a href="{{ route('orders.show', $order) }}" class="btn-outline w-full block text-center">Cancel</a>
        </div>
    </div>
</form>
@endsection
