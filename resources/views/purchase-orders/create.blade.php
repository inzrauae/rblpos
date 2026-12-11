@extends('layouts.app')
@section('title','New Purchase Order')
@section('page_title','📋 New Purchase Order')
@section('page_subtitle','Create a purchase order to a supplier')

@section('header_actions')
<a href="{{ route('purchase-orders.index') }}" class="btn-outline">← Back</a>
@endsection

@section('content')
@if($errors->any())
<div class="mb-4 px-5 py-4 rounded-xl text-sm" style="background:rgb(var(--danger) / 0.10);border:1px solid rgb(var(--danger) / 0.3);color:rgb(var(--danger));">
    <p class="font-bold mb-1">⚠️ Please fix the errors below:</p>
    <ul class="list-disc list-inside">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

<form method="POST" action="{{ route('purchase-orders.store') }}" id="poForm">
@csrf
<div x-data="poForm()" x-init="init()" class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    {{-- Left: PO Details --}}
    <div class="lg:col-span-2 space-y-5">

        {{-- Header info --}}
        <div class="glass-card p-5">
            <h3 class="font-bold text-base mb-4" style="color:var(--text-heading)">📋 Order Details</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="form-label">Supplier <span class="text-red-500">*</span></label>
                    <select name="supplier_id" required class="input-crystal py-2 w-full">
                        <option value="">— Select Supplier —</option>
                        @foreach($suppliers as $s)
                        <option value="{{ $s->id }}" @selected(old('supplier_id')==$s->id || request('supplier_id')==$s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Order Date <span class="text-red-500">*</span></label>
                    <input type="date" name="order_date" required value="{{ old('order_date', today()->format('Y-m-d')) }}" class="input-crystal py-2 w-full">
                </div>
                <div>
                    <label class="form-label">Expected Delivery</label>
                    <input type="date" name="expected_date" value="{{ old('expected_date') }}" class="input-crystal py-2 w-full">
                </div>
                <div>
                    <label class="form-label">Shipping / Freight Cost</label>
                    <input type="number" name="shipping_cost" x-model.number="shippingCost" min="0" step="0.01"
                           value="{{ old('shipping_cost', 0) }}" class="input-crystal py-2 w-full" @input="recalc()">
                </div>
                <div class="md:col-span-2">
                    <label class="form-label">Notes / Terms</label>
                    <textarea name="notes" rows="2" class="input-crystal py-2 w-full">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Items --}}
        <div class="glass-card p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-base" style="color:var(--text-heading)">📦 Order Items</h3>
                <button type="button" @click="addItem()" class="btn-crystal btn-sm">➕ Add Item</button>
            </div>

            {{-- Add item row --}}
            <div class="flex gap-3 mb-4 p-3 rounded-xl" style="background:rgb(var(--brand-500) / 0.05);border:1px solid rgb(var(--brand-500) / 0.15);">
                <div class="flex-1">
                    <select x-model="newItem.product_id" class="input-crystal py-2 w-full text-sm" @change="fillItemCost()">
                        <option value="">— Select Product —</option>
                        @foreach($products as $p)
                        <option value="{{ $p->id }}" data-cost="{{ $p->batches->first()?->cost_price ?? 0 }}" data-name="{{ $p->name }}" data-sku="{{ $p->sku }}">
                            {{ $p->name }} @if($p->sku)({{ $p->sku }})@endif
                        </option>
                        @endforeach
                    </select>
                </div>
                <input type="number" x-model.number="newItem.qty" min="1" placeholder="Qty" class="input-crystal py-2 w-20 text-center">
                <input type="number" x-model.number="newItem.cost" min="0" step="0.01" placeholder="Unit Cost" class="input-crystal py-2 w-28">
                <button type="button" @click="addItem()" class="btn-crystal px-4">Add →</button>
            </div>

            <p x-show="items.length===0" class="text-sm text-center py-4" style="color:var(--text-muted)">No items added yet. Use the form above to add products.</p>

            <table class="w-full text-sm" x-show="items.length>0">
                <thead>
                    <tr class="text-xs font-bold border-b" style="color:var(--text-muted);border-color:var(--border)">
                        <th class="text-left py-2">#</th>
                        <th class="text-left py-2">Product</th>
                        <th class="text-right py-2 w-20">Qty</th>
                        <th class="text-right py-2 w-28">Unit Cost</th>
                        <th class="text-right py-2 w-28">Line Total</th>
                        <th class="w-10"></th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(item, idx) in items" :key="idx">
                        <tr class="border-b" style="border-color:var(--border)">
                            <td class="py-2 text-xs font-mono" style="color:var(--text-muted)" x-text="idx+1"></td>
                            <td class="py-2 font-semibold" style="color:var(--text-primary)" x-text="item.name"></td>
                            <td class="py-2">
                                <input type="number" :name="'items['+idx+'][qty_ordered]'" x-model.number="item.qty"
                                       min="1" class="input-crystal py-1 w-20 text-center text-sm" @input="recalc()">
                                <input type="hidden" :name="'items['+idx+'][product_id]'" :value="item.product_id">
                                <input type="hidden" :name="'items['+idx+'][unit_cost]'" :value="item.cost">
                            </td>
                            <td class="py-2 text-right font-mono">
                                <input type="number" :name="'items['+idx+'][unit_cost]'" x-model.number="item.cost"
                                       min="0" step="0.01" class="input-crystal py-1 w-28 text-right text-sm" @input="recalc()">
                            </td>
                            <td class="py-2 text-right font-bold" style="color:rgb(var(--brand-600))"
                                x-text="formatCurrency(item.qty * item.cost)"></td>
                            <td class="py-2">
                                <button type="button" @click="items.splice(idx,1); recalc()"
                                        class="w-7 h-7 rounded-lg flex items-center justify-center"
                                        style="background:rgb(var(--danger) / 0.1);color:rgb(var(--danger));">✕</button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Right: Summary --}}
    <div class="space-y-5">
        <div class="glass-card p-5">
            <h3 class="font-bold text-base mb-4" style="color:var(--text-heading)">💰 Order Summary</h3>
            <div class="space-y-3 text-sm">
                <div class="flex justify-between">
                    <span style="color:var(--text-muted)">Items Subtotal</span>
                    <span class="font-bold" x-text="formatCurrency(subtotal)"></span>
                </div>
                <div class="flex justify-between">
                    <span style="color:var(--text-muted)">Shipping</span>
                    <span x-text="formatCurrency(shippingCost)"></span>
                </div>
                <div class="border-t pt-3 flex justify-between font-bold text-base" style="border-color:var(--border)">
                    <span style="color:var(--text-primary)">TOTAL</span>
                    <span style="color:rgb(var(--brand-600))" x-text="formatCurrency(subtotal + shippingCost)"></span>
                </div>
                <div class="flex justify-between text-xs" style="color:var(--text-muted)">
                    <span>Items</span><span x-text="items.length + ' products'"></span>
                </div>
            </div>
        </div>
        <button type="submit" class="btn-crystal w-full py-3 font-bold text-base">📋 Create Purchase Order</button>
        <a href="{{ route('purchase-orders.index') }}" class="btn-outline w-full py-2.5 text-center block">Cancel</a>
    </div>

</div>
</form>

<script>
function poForm() {
    return {
        items: [],
        newItem: { product_id: '', qty: 1, cost: 0, name: '' },
        shippingCost: 0,
        subtotal: 0,
        currency: '{{ $settings["currency_symbol"] ?? "Rs." }}',

        init() {},

        fillItemCost() {
            const sel = document.querySelector(`select[x-model="newItem.product_id"]`);
            if (!sel) return;
            const opt = sel.options[sel.selectedIndex];
            this.newItem.cost = parseFloat(opt?.dataset?.cost) || 0;
            this.newItem.name = opt?.dataset?.name || '';
        },

        addItem() {
            if (!this.newItem.product_id) { alert('Please select a product'); return; }
            if (!this.newItem.qty || this.newItem.qty < 1) { alert('Quantity must be at least 1'); return; }
            this.items.push({ ...this.newItem });
            this.newItem = { product_id: '', qty: 1, cost: 0, name: '' };
            this.recalc();
        },

        recalc() {
            this.subtotal = this.items.reduce((sum, i) => sum + (i.qty * i.cost), 0);
        },

        formatCurrency(val) {
            return this.currency + parseFloat(val || 0).toFixed(2);
        }
    }
}
</script>
@endsection
