@extends('layouts.app')
@section('title','Process Return')
@section('page_title','🔄 Process Return')
@section('page_subtitle','Find order & select items to return')

@section('content')
<div x-data="returnProcess()" x-init="@if(request('order_id')) prefillOrderId({{ request('order_id') }}) @endif" class="space-y-4">

    {{-- Step 1: Search Order --}}
    <div class="glass-card p-5" x-show="step===1">
        <h3 class="font-bold text-base mb-4" style="color:var(--text-primary)">🔍 Step 1 — Find Order</h3>
        <div class="flex gap-3">
            <input type="text" x-model="orderSearch"
                   @keydown.enter.prevent="searchOrder()"
                   placeholder="Enter Order Number (e.g. ORD-20240101-0001)…"
                   class="input-crystal flex-1">
            <button @click="searchOrder()" class="btn-crystal" :disabled="searching">
                <span x-show="!searching">🔍 Find</span>
                <span x-show="searching">⏳</span>
            </button>
        </div>
        <div x-show="orderError" class="mt-3 p-3 rounded-xl text-rose-600 text-sm" style="background:rgb(var(--danger) / 0.08);">
            ❌ <span x-text="orderError"></span>
        </div>
    </div>

    {{-- Step 2: Select Items --}}
    <template x-if="step===2 && order">
        <div class="space-y-4">
            {{-- Order Summary --}}
            <div class="glass-card p-5">
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <h3 class="font-bold text-base" style="color:var(--text-primary)" x-text="'📋 Order: ' + order.order_number"></h3>
                        <p class="text-sm" style="color:var(--text-muted)" x-text="'Customer: '+(order.customer_name||'Walk-in')+' · Date: '+order.date"></p>
                    </div>
                    <button @click="step=1;order=null;" class="btn-outline btn-sm">← Back</button>
                </div>
            </div>

            {{-- Items to Return --}}
            <div class="glass-card overflow-hidden">
                <div class="px-5 py-4 border-b" style="border-color:var(--border)"><h3 class="font-bold text-sm" style="color:var(--text-primary)">📦 Select Items to Return</h3></div>
                <div class="p-5 space-y-3">
                    <template x-for="(item, i) in order.items" :key="item.id">
                        <div class="p-4 rounded-xl border" :class="selected[i].qty>0?'ring-1 ring-crystal-500':''" style="border-color:var(--border);">
                            <div class="flex items-start gap-4">
                                <input type="checkbox" :id="'chk'+i" x-model="selected[i].checked"
                                       @change="selected[i].checked ? selected[i].qty=1 : selected[i].qty=0"
                                       class="mt-1 w-4 h-4 accent-crystal-600">
                                <div class="flex-1">
                                    <label :for="'chk'+i" class="cursor-pointer">
                                        <p class="font-semibold text-sm" style="color:var(--text-primary)" x-text="item.product_name"></p>
                                        <p class="text-xs" style="color:var(--text-muted)"
                                           x-text="'Ordered: '+item.quantity+' · Returnable: '+item.returnable_qty+' · Price: '+formatCurrency(item.unit_price)"></p>
                                    </label>
                                    <div x-show="selected[i].checked" class="grid grid-cols-3 gap-3 mt-3">
                                        <div>
                                            <label class="text-xs font-semibold mb-1 block" style="color:var(--text-muted)">Return Qty</label>
                                            <input type="number" x-model.number="selected[i].qty" :max="item.returnable_qty" min="1" class="input-crystal py-1.5">
                                        </div>
                                        <div>
                                            <label class="text-xs font-semibold mb-1 block" style="color:var(--text-muted)">Condition</label>
                                            <select x-model="selected[i].condition" class="input-crystal py-1.5">
                                                <option value="good">✅ Good</option>
                                                <option value="damaged">💥 Damaged</option>
                                                <option value="defective">⚠️ Defective</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="text-xs font-semibold mb-1 block" style="color:var(--text-muted)">Disposition</label>
                                            <select x-model="selected[i].disposition" class="input-crystal py-1.5">
                                                <option value="restock">📦 Restock</option>
                                                <option value="damaged_stock">💥 Damaged Stock</option>
                                                <option value="dispose">🗑️ Dispose</option>
                                                <option value="vendor_return">🚚 Vendor Return</option>
                                            </select>
                                        </div>
                                        <div class="col-span-3">
                                            <label class="text-xs font-semibold mb-1 block" style="color:var(--text-muted)">Item Reason</label>
                                            <input type="text" x-model="selected[i].reason" class="input-crystal py-1.5" placeholder="Reason…">
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="font-bold text-sm text-crystal-600" x-text="formatCurrency(item.unit_price*selected[i].qty)"></p>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Return Details --}}
            <div class="glass-card p-5 space-y-4" x-show="hasSelection">
                <h3 class="font-bold text-sm" style="color:var(--text-primary)">📝 Return Details</h3>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-xs font-semibold mb-1.5 block" style="color:var(--text-muted)">Return Reason *</label>
                        <select x-model="reason" class="input-crystal">
                            <option value="">Select reason…</option>
                            <option value="defective">⚠️ Defective Item</option>
                            <option value="wrong_item">📦 Wrong Item</option>
                            <option value="customer_changed_mind">🤷 Customer Changed Mind</option>
                            <option value="damaged_in_transit">💥 Damaged in Transit</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-semibold mb-1.5 block" style="color:var(--text-muted)">Notes</label>
                        <input type="text" x-model="notes" class="input-crystal" placeholder="Additional notes…">
                    </div>
                </div>

                {{-- Refund Payment --}}
                <div>
                    <h4 class="font-semibold text-sm mb-2" style="color:var(--text-primary)">💵 Refund Method</h4>
                    <div class="flex gap-3 items-center">
                        <div class="grid grid-cols-3 gap-2 flex-1">
                            @foreach(['cash'=>'💵 Cash','card'=>'💳 Card','store_credit'=>'🎁 Store Credit'] as $m=>$label)
                            <button class="pay-btn" :class="refundMethod==='{{ $m }}' ? 'selected' : ''" @click="refundMethod='{{ $m }}'">
                                {{ $label }}
                            </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="p-4 rounded-xl" style="background:rgb(var(--brand-500) / 0.06);border:1px solid rgb(var(--brand-500) / 0.15);">
                    <div class="flex justify-between font-bold text-base" style="color:var(--text-primary)">
                        <span>Total Refund</span>
                        <span class="text-crystal-600 dark:text-crystal-400" x-text="formatCurrency(totalRefund)"></span>
                    </div>
                </div>

                <div class="flex gap-3">
                    <button @click="submitReturn()" :disabled="!reason || submitting" class="btn-crystal btn-lg" :class="(!reason||submitting)?'opacity-50 cursor-not-allowed':''">
                        <span x-show="!submitting">✅ Process Return</span>
                        <span x-show="submitting">⏳ Processing…</span>
                    </button>
                    <button @click="step=1;order=null;" class="btn-outline btn-lg">Cancel</button>
                </div>
            </div>
        </div>
    </template>

    {{-- Hidden form --}}
    <form id="returnForm" method="POST" action="{{ route('returns.store') }}" style="display:none;">
        @csrf
        <div id="returnFormFields"></div>
    </form>

</div>
@endsection

@push('scripts')
<script>
function returnProcess() {
    return {
        step: 1,
        order: null,
        orderSearch: '',
        orderError: '',
        searching: false,
        selected: [],
        reason: '',
        notes: '',
        refundMethod: 'cash',
        submitting: false,
        currencySymbol: '{{ $settings['currency_symbol'] ?? 'Rs.' }}',

        get hasSelection() {
            return this.selected.some(s => s.checked && s.qty > 0);
        },
        get totalRefund() {
            if (!this.order) return 0;
            return this.order.items.reduce((sum, item, i) => {
                if (this.selected[i]?.checked) {
                    return sum + item.unit_price * (this.selected[i].qty || 0);
                }
                return sum;
            }, 0);
        },

        async prefillOrderId(id) {
            this.orderSearch = id.toString();
            await this.searchOrder();
        },

        async searchOrder() {
            if (!this.orderSearch) return;
            this.searching = true;
            this.orderError = '';
            try {
                const res = await fetch(`{{ route('returns.search-order') }}?order_number=${encodeURIComponent(this.orderSearch)}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (data.error) { this.orderError = data.error; }
                else {
                    this.order = data;
                    this.selected = data.items.map(item => ({
                        checked: false, qty: 1,
                        condition: 'good', disposition: 'restock', reason: ''
                    }));
                    this.step = 2;
                }
            } catch {
                this.orderError = 'Network error. Try again.';
            }
            this.searching = false;
        },

        async submitReturn() {
            if (!this.reason || this.submitting) return;
            this.submitting = true;
            const items = this.order.items
                .map((item, i) => ({ ...item, ...this.selected[i] }))
                .filter(i => i.checked && i.qty > 0);

            const formEl = document.getElementById('returnFormFields');
            formEl.innerHTML = '';
            const add = (name, val) => {
                const inp = document.createElement('input');
                inp.type='hidden'; inp.name=name; inp.value=val;
                formEl.appendChild(inp);
            };
            add('order_id', this.order.id);
            add('reason', this.reason);
            add('notes', this.notes);
            add('refund_method', this.refundMethod);
            add('refund_amount', this.totalRefund);
            items.forEach((item, idx) => {
                add(`items[${idx}][order_item_id]`, item.id);
                add(`items[${idx}][product_id]`, item.product_id);
                add(`items[${idx}][batch_id]`, item.batch_id || '');
                add(`items[${idx}][quantity]`, item.qty);
                add(`items[${idx}][unit_price]`, item.unit_price);
                add(`items[${idx}][refund_amount]`, item.unit_price * item.qty);
                add(`items[${idx}][condition]`, item.condition);
                add(`items[${idx}][disposition]`, item.disposition);
                add(`items[${idx}][reason]`, item.reason);
                add(`items[${idx}][product_name]`, item.product_name);
            });
            document.getElementById('returnForm').submit();
        },

        formatCurrency(val) {
            return this.currencySymbol + (parseFloat(val)||0).toFixed(2);
        },
    };
}
</script>
@endpush
