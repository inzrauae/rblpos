@extends('layouts.app')
@section('title','New Purchase Return')
@section('page_title','↩ New Purchase Return')
@section('page_subtitle','Return goods to supplier / create debit note')

@section('header_actions')
<a href="{{ route('purchase-returns.index') }}" class="btn-outline">← Back</a>
@endsection

@section('content')
@if($errors->any())
<div class="mb-4 px-5 py-4 rounded-xl text-sm" style="background:rgb(var(--danger) / 0.10);border:1px solid rgb(var(--danger) / 0.3);color:rgb(var(--danger));">
    <p class="font-bold mb-1">⚠️ Errors:</p>
    <ul class="list-disc list-inside">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

<form method="POST" action="{{ route('purchase-returns.store') }}">
@csrf
@if($grn)<input type="hidden" name="grn_id" value="{{ $grn->id }}">@endif

<div x-data="returnForm()" x-init="init()" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-5">

        <div class="glass-card p-5">
            <h3 class="font-bold text-base mb-4" style="color:var(--text-heading)">↩ Return Details</h3>
            @if($grn)
            <div class="mb-4 p-3 rounded-xl text-sm" style="background:rgb(var(--danger) / 0.06);border:1px solid rgb(var(--danger) / 0.2);">
                <p class="font-bold" style="color:rgb(var(--danger));">Return from GRN: {{ $grn->grn_number }}</p>
                <p style="color:var(--text-muted)">Supplier: {{ $grn->supplier->name }}</p>
            </div>
            @endif
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="form-label">Supplier <span class="text-red-500">*</span></label>
                    <select name="supplier_id" required class="input-crystal py-2 w-full">
                        <option value="">— Select Supplier —</option>
                        @foreach($suppliers as $s)
                        <option value="{{ $s->id }}" @selected(old('supplier_id')==$s->id || ($grn && $grn->supplier_id==$s->id))>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Return Date <span class="text-red-500">*</span></label>
                    <input type="date" name="return_date" required value="{{ old('return_date', today()->format('Y-m-d')) }}" class="input-crystal py-2 w-full">
                </div>
                <div>
                    <label class="form-label">Return Reason <span class="text-red-500">*</span></label>
                    <input type="text" name="reason" required value="{{ old('reason') }}" class="input-crystal py-2 w-full" placeholder="e.g. Defective, Wrong item…">
                </div>
                <div class="md:col-span-2">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" rows="2" class="input-crystal py-2 w-full">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>

        <div class="glass-card p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-base" style="color:var(--text-heading)">📦 Items to Return</h3>
                <button type="button" @click="addItem()" class="btn-crystal btn-sm">➕ Add Item</button>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-5 gap-2 mb-4 p-3 rounded-xl" style="background:rgb(var(--danger) / 0.04);border:1px solid rgb(var(--danger) / 0.15);">
                <div class="col-span-2">
                    <label class="text-xs font-semibold block mb-1" style="color:var(--text-muted)">Product</label>
                    <select x-model="newItem.product_id" class="input-crystal py-1.5 w-full text-sm" @change="fillItem()">
                        <option value="">— Product —</option>
                        @if($grn)
                            @foreach($grn->items as $gi)
                            <option value="{{ $gi->product_id }}" data-cost="{{ $gi->unit_cost }}" data-batch="{{ $gi->product_batch_id }}" data-name="{{ $gi->product->name }}">{{ $gi->product->name }}</option>
                            @endforeach
                        @else
                            {{-- show all products if no GRN context --}}
                        @endif
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold block mb-1" style="color:var(--text-muted)">Qty</label>
                    <input type="number" x-model.number="newItem.qty" min="1" class="input-crystal py-1.5 w-full text-sm">
                </div>
                <div>
                    <label class="text-xs font-semibold block mb-1" style="color:var(--text-muted)">Unit Cost</label>
                    <input type="number" x-model.number="newItem.cost" min="0" step="0.01" class="input-crystal py-1.5 w-full text-sm">
                </div>
                <div class="flex items-end">
                    <button type="button" @click="addItem()" class="btn-danger w-full py-1.5 text-sm">Add</button>
                </div>
            </div>

            <p x-show="items.length===0" class="text-sm text-center py-4" style="color:var(--text-muted)">No items added.</p>

            <table class="w-full text-sm" x-show="items.length>0">
                <thead>
                    <tr class="text-xs font-bold border-b" style="color:var(--text-muted);border-color:var(--border)">
                        <th class="text-left py-2">Product</th>
                        <th class="text-right py-2">Qty</th>
                        <th class="text-right py-2">Unit Cost</th>
                        <th class="text-right py-2">Line Total</th>
                        <th class="w-8"></th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(item, idx) in items" :key="idx">
                        <tr class="border-b" style="border-color:var(--border)">
                            <td class="py-2 font-semibold text-sm" style="color:var(--text-primary)" x-text="item.name">
                                <input type="hidden" :name="'items['+idx+'][product_id]'" :value="item.product_id">
                                <input type="hidden" :name="'items['+idx+'][product_batch_id]'" :value="item.batch_id">
                            </td>
                            <td class="py-2 text-right">
                                <input type="number" :name="'items['+idx+'][qty_returned]'" x-model.number="item.qty"
                                       min="1" class="input-crystal py-1 w-16 text-center text-sm" @input="recalc()">
                            </td>
                            <td class="py-2 text-right">
                                <input type="number" :name="'items['+idx+'][unit_cost]'" x-model.number="item.cost"
                                       min="0" step="0.01" class="input-crystal py-1 w-24 text-right text-sm" @input="recalc()">
                            </td>
                            <td class="py-2 text-right font-bold text-red-500" x-text="formatCurrency(item.qty*item.cost)"></td>
                            <td class="py-2">
                                <button type="button" @click="items.splice(idx,1);recalc()"
                                        class="w-7 h-7 rounded-lg flex items-center justify-center"
                                        style="background:rgb(var(--danger) / 0.1);color:rgb(var(--danger));">✕</button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <div class="space-y-5">
        <div class="glass-card p-5">
            <h3 class="font-bold text-base mb-3" style="color:var(--text-heading)">💰 Summary</h3>
            <div class="space-y-2 text-sm">
                <div class="border-t pt-2 flex justify-between font-bold text-base" style="border-color:var(--border)">
                    <span style="color:var(--text-primary)">Total Return</span>
                    <span class="text-red-500" x-text="formatCurrency(total)"></span>
                </div>
            </div>
            <div class="mt-4 p-3 rounded-xl text-xs" style="background:rgb(var(--danger) / 0.06);border:1px solid rgb(var(--danger) / 0.2);color:rgb(var(--danger));">
                <p class="font-bold">⚠️ Stock Deduction</p>
                <p>Creating this return will deduct stock from inventory immediately.</p>
            </div>
        </div>
        <button type="submit" class="btn-danger w-full py-3 font-bold">↩ Create Return & Deduct Stock</button>
        <a href="{{ route('purchase-returns.index') }}" class="btn-outline w-full py-2.5 text-center block">Cancel</a>
    </div>
</div>
</form>

<script>
function returnForm() {
    return {
        items: @if($grn) {!! json_encode($grn->items->map(fn($i) => ['product_id'=>$i->product_id,'name'=>$i->product->name,'qty'=>1,'cost'=>$i->unit_cost,'batch_id'=>$i->product_batch_id])) !!} @else [] @endif,
        newItem: { product_id: '', qty: 1, cost: 0, name: '', batch_id: null },
        total: 0,
        currency: '{{ $settings["currency_symbol"] ?? "Rs." }}',
        init() { this.recalc(); },
        fillItem() {
            const sel = document.querySelector('select[x-model="newItem.product_id"]');
            const opt = sel?.options[sel?.selectedIndex];
            this.newItem.cost = parseFloat(opt?.dataset?.cost) || 0;
            this.newItem.batch_id = opt?.dataset?.batch || null;
            this.newItem.name = opt?.dataset?.name || '';
        },
        addItem() {
            if (!this.newItem.product_id) { alert('Select a product'); return; }
            this.items.push({ ...this.newItem });
            this.newItem = { product_id: '', qty: 1, cost: 0, name: '', batch_id: null };
            this.recalc();
        },
        recalc() { this.total = this.items.reduce((s, i) => s + i.qty * i.cost, 0); },
        formatCurrency(v) { return this.currency + parseFloat(v||0).toFixed(2); }
    }
}
</script>
@endsection
