@extends('layouts.app')
@section('title','Create GRN')
@section('page_title','📥 Create GRN')
@section('page_subtitle','Record goods received from supplier')

@section('header_actions')
<a href="{{ route('grn.index') }}" class="btn-outline">← Back</a>
@endsection

@section('content')
@if($errors->any())
<div class="mb-4 px-5 py-4 rounded-xl text-sm" style="background:rgb(var(--danger) / 0.10);border:1px solid rgb(var(--danger) / 0.3);color:rgb(var(--danger));">
    <p class="font-bold mb-1">⚠️ Please fix errors:</p>
    <ul class="list-disc list-inside">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

<form method="POST" action="{{ route('grn.store') }}">
@csrf
@if($po) <input type="hidden" name="purchase_order_id" value="{{ $po->id }}"> @endif

<div x-data="grnForm()" x-init="init()" class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <div class="lg:col-span-2 space-y-5">

        {{-- Header --}}
        <div class="glass-card p-5">
            <h3 class="font-bold text-base mb-4" style="color:var(--text-heading)">📥 GRN Details</h3>
            @if($po)
            <div class="mb-4 p-3 rounded-xl text-sm" style="background:rgb(var(--brand-500) / 0.08);border:1px solid rgb(var(--brand-500) / 0.2);">
                <p class="font-bold" style="color:rgb(var(--brand-600))">Receiving against PO: {{ $po->po_number }}</p>
                <p style="color:var(--text-muted)">Supplier: {{ $po->supplier->name }}</p>
            </div>
            @endif
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="form-label">Supplier <span class="text-red-500">*</span></label>
                    <select name="supplier_id" required class="input-crystal py-2 w-full">
                        <option value="">— Select Supplier —</option>
                        @foreach($suppliers as $s)
                        <option value="{{ $s->id }}"
                            @selected(old('supplier_id') == $s->id || ($po && $po->supplier_id == $s->id))>
                            {{ $s->name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Received Date <span class="text-red-500">*</span></label>
                    <input type="date" name="received_date" required value="{{ old('received_date', today()->format('Y-m-d')) }}" class="input-crystal py-2 w-full">
                </div>
                <div>
                    <label class="form-label">Supplier Invoice Number</label>
                    <input type="text" name="invoice_number" value="{{ old('invoice_number') }}" class="input-crystal py-2 w-full" placeholder="INV-2024-001">
                </div>
                <div class="md:col-span-2">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" rows="2" class="input-crystal py-2 w-full">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Items --}}
        <div class="glass-card p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-base" style="color:var(--text-heading)">📦 Items Received</h3>
                <button type="button" @click="addItem()" class="btn-crystal btn-sm">➕ Add Item</button>
            </div>

            {{-- Add row --}}
            <div class="grid grid-cols-2 md:grid-cols-6 gap-2 mb-4 p-3 rounded-xl" style="background:rgb(var(--brand-500) / 0.05);border:1px solid rgb(var(--brand-500) / 0.15);">
                <div class="col-span-2">
                    <label class="text-xs font-semibold block mb-1" style="color:var(--text-muted)">Product</label>
                    <select x-model="newItem.product_id" class="input-crystal py-1.5 w-full text-sm">
                        <option value="">— Product —</option>
                        @foreach($products as $p)
                        <option value="{{ $p->id }}" data-name="{{ $p->name }}" data-sku="{{ $p->sku }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold block mb-1" style="color:var(--text-muted)">Qty</label>
                    <input type="number" x-model.number="newItem.qty" min="1" class="input-crystal py-1.5 w-full text-sm text-center">
                </div>
                <div>
                    <label class="text-xs font-semibold block mb-1" style="color:var(--text-muted)">Unit Cost</label>
                    <input type="number" x-model.number="newItem.cost" min="0" step="0.01" class="input-crystal py-1.5 w-full text-sm">
                </div>
                <div>
                    <label class="text-xs font-semibold block mb-1" style="color:var(--text-muted)">Sell Price</label>
                    <input type="number" x-model.number="newItem.sellPrice" min="0" step="0.01" class="input-crystal py-1.5 w-full text-sm">
                </div>
                <div class="flex items-end">
                    <button type="button" @click="addItem()" class="btn-crystal w-full py-1.5 text-sm">Add</button>
                </div>
            </div>

            <p x-show="items.length===0" class="text-sm text-center py-4" style="color:var(--text-muted)">No items yet. Add products above.</p>

            <div x-show="items.length>0" class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-xs font-bold border-b" style="color:var(--text-muted);border-color:var(--border)">
                            <th class="text-left py-2">#</th>
                            <th class="text-left py-2">Product</th>
                            <th class="text-right py-2">Qty</th>
                            <th class="text-right py-2">Unit Cost</th>
                            <th class="text-right py-2">Sell Price</th>
                            <th class="text-right py-2">Line Total</th>
                            <th class="w-8"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(item, idx) in items" :key="idx">
                            <tr class="border-b" style="border-color:var(--border)">
                                <td class="py-2 text-xs" style="color:var(--text-muted)" x-text="idx+1"></td>
                                <td class="py-2 font-semibold" style="color:var(--text-primary)" x-text="item.name"></td>
                                <td class="py-2 text-right">
                                    <input type="number" :name="'items['+idx+'][qty_received]'" x-model.number="item.qty"
                                           min="1" class="input-crystal py-1 w-16 text-center text-sm" @input="recalc()">
                                    <input type="hidden" :name="'items['+idx+'][product_id]'" :value="item.product_id">
                                </td>
                                <td class="py-2 text-right">
                                    <input type="number" :name="'items['+idx+'][unit_cost]'" x-model.number="item.cost"
                                           min="0" step="0.01" class="input-crystal py-1 w-24 text-right text-sm" @input="recalc()">
                                </td>
                                <td class="py-2 text-right">
                                    <input type="number" :name="'items['+idx+'][selling_price]'" x-model.number="item.sellPrice"
                                           min="0" step="0.01" class="input-crystal py-1 w-24 text-right text-sm">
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
    </div>

    {{-- Sidebar --}}
    <div class="space-y-5">
        <div class="glass-card p-5">
            <h3 class="font-bold text-base mb-3" style="color:var(--text-heading)">💰 Summary</h3>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between"><span style="color:var(--text-muted)">Items</span><span x-text="items.length + ' products'"></span></div>
                <div class="border-t pt-2 flex justify-between font-bold text-base" style="border-color:var(--border)">
                    <span style="color:var(--text-primary)">Total Value</span>
                    <span style="color:rgb(var(--brand-600))" x-text="formatCurrency(total)"></span>
                </div>
            </div>
            <div class="mt-4 p-3 rounded-xl text-xs" style="background:rgb(var(--success) / 0.08);border:1px solid rgb(var(--success) / 0.2);color:rgb(var(--success));">
                <p class="font-bold">✅ Stock Update</p>
                <p>Saving this GRN will create new product batches and update your inventory automatically.</p>
            </div>
        </div>
        <button type="submit" class="btn-crystal w-full py-3 font-bold">📥 Record GRN & Update Stock</button>
        <a href="{{ route('grn.index') }}" class="btn-outline w-full py-2.5 text-center block">Cancel</a>
    </div>
</div>
</form>

<script>
function grnForm() {
    return {
        items: @if($po) {!! json_encode($po->items->map(fn($i) => ['product_id'=>$i->product_id,'name'=>$i->product->name,'qty'=>$i->qty_pending,'cost'=>$i->unit_cost,'sellPrice'=>0,'po_item_id'=>$i->id])) !!} @else [] @endif,
        newItem: { product_id: '', qty: 1, cost: 0, sellPrice: 0, name: '' },
        total: 0,
        currency: '{{ $settings["currency_symbol"] ?? "Rs." }}',

        init() { this.recalc(); },

        addItem() {
            if (!this.newItem.product_id) { alert('Please select a product'); return; }
            const sel = document.querySelector('select[x-model="newItem.product_id"]');
            const opt = sel?.options[sel.selectedIndex];
            this.newItem.name = opt?.dataset?.name || 'Unknown';
            this.items.push({ ...this.newItem });
            this.newItem = { product_id: '', qty: 1, cost: 0, sellPrice: 0, name: '' };
            this.recalc();
        },

        recalc() {
            this.total = this.items.reduce((s, i) => s + i.qty * i.cost, 0);
        },

        formatCurrency(v) { return this.currency + parseFloat(v || 0).toFixed(2); }
    }
}
</script>
@endsection
