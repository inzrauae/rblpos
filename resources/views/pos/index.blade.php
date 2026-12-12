@extends('layouts.app')

@section('title', 'POS Terminal')
@section('page_title', 'POS Terminal')
@section('page_subtitle', $posMode === 'keyboard' ? 'Traditional Cashier — Keyboard & Scanner' : 'Visual Grid Mode')

@section('header_actions')
<button onclick="window.dispatchEvent(new CustomEvent('open-return-panel'))"
        class="btn-outline flex items-center gap-2">
    <i class="ph ph-arrow-counter-clockwise" style="font-size:16px;color:rgb(var(--danger));"></i>
    <span class="max-md:hidden">Process</span> Return
    <kbd class="text-[10px] opacity-50 font-mono ml-1">F4</kbd>
</button>
@endsection

@section('content')
<div x-data="posTerminal()" x-init="init()" class="flex flex-col md:flex-row gap-3 md:gap-4 md:h-[calc(100vh-140px)] {{ $posMode === 'keyboard' ? '' : 'max-md:pb-24' }}"
     @open-return-panel.window="showReturnPanel=true; $nextTick(()=>$refs.returnSearchInput?.focus())"
     @keydown.f1.window.prevent="openPaymentModal()"
     @keydown.f2.window.prevent="clearCart()"
     @keydown.f3.window.prevent="$refs.scanInput && $refs.scanInput.focus()"
     @keydown.f4.window.prevent="showReturnPanel=true; $nextTick(()=>$refs.returnSearchInput?.focus())"
     @keydown.escape.window="showPaymentModal=false; showReceipt=false; if(showReturnPanel) showReturnPanel=false; showShortcutHelp=false;"
     @keydown.f5.window.prevent="$nextTick(() => document.querySelector('[x-model=customerSearch]')?.focus())"
     @keydown.f6.window.prevent="showQuickDiscount=true"
     @keydown.f7.window.prevent="holdBill()"
     @keydown.f8.window.prevent="recallBill()"
     @keydown.f9.window.prevent="togglePosMode()"
     @keydown.f12.window.prevent="showShortcutHelp=!showShortcutHelp"
     @keydown.ctrl.w.window.prevent="sendWhatsApp()"
     @keydown.window="handleKeydown($event)">

    {{-- ══ Returns Slide-Over Panel ══ --}}
    <div x-show="showReturnPanel"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="translate-x-full opacity-0"
         x-transition:enter-end="translate-x-0 opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="translate-x-0 opacity-100"
         x-transition:leave-end="translate-x-full opacity-0"
         class="fixed inset-y-0 right-0 z-50 w-full max-w-2xl flex flex-col shadow-2xl"
         style="background:var(--bg-card);border-left:1px solid var(--border);">

        {{-- Panel Header --}}
        <div class="flex items-center justify-between px-5 py-4 border-b flex-shrink-0" style="border-color:var(--border);">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl flex items-center justify-center" style="background:rgb(var(--danger) / 0.1);">
                    <i class="ph ph-arrow-counter-clockwise" style="font-size:18px;color:rgb(var(--danger));"></i>
                </div>
                <div>
                    <h2 class="font-bold text-base" style="color:var(--text-primary)">Process Return</h2>
                    <p class="text-xs" style="color:var(--text-muted)" x-text="returnStep===1 ? 'Search for order to return' : 'Select items & confirm refund'"></p>
                </div>
            </div>
            <button @click="closeReturnPanel()" class="w-8 h-8 rounded-lg flex items-center justify-center hover:opacity-70 transition"
                    style="background:rgb(var(--danger) / 0.08);color:rgb(var(--danger));">
                <i class="ph ph-x" style="font-size:16px;"></i>
            </button>
        </div>

        {{-- Panel Body --}}
        <div class="flex-1 overflow-y-auto p-5 space-y-4">

            {{-- Step 1: Search Order --}}
            <div x-show="returnStep===1" class="space-y-4">
                <div class="flex gap-2">
                    <div class="relative flex-1">
                        <i class="ph ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2" style="font-size:16px;color:var(--text-muted);"></i>
                        <input type="text"
                               x-ref="returnSearchInput"
                               x-model="returnSearch"
                               @keydown.enter.prevent="searchReturnOrder()"
                               placeholder="Enter Order Number (e.g. ORD-20260521-0001)…"
                               class="input-crystal pl-9 py-3"
                               autocomplete="off">
                    </div>
                    <button @click="searchReturnOrder()" :disabled="returnSearching" class="btn-crystal px-5">
                        <i class="ph ph-magnifying-glass" style="font-size:16px;" x-show="!returnSearching"></i>
                        <i class="ph ph-circle-notch animate-spin" style="font-size:16px;" x-show="returnSearching"></i>
                    </button>
                </div>
                <div x-show="returnError" class="p-3 rounded-xl text-sm flex items-center gap-2"
                     style="background:rgb(var(--danger) / 0.08);color:rgb(var(--danger));border:1px solid rgb(var(--danger) / 0.2);">
                    <i class="ph ph-warning-circle"></i> <span x-text="returnError"></span>
                </div>
                <div class="p-4 rounded-xl text-sm" style="background:rgb(var(--brand-600) / 0.06);border:1px solid rgb(var(--brand-600) / 0.12);">
                    <p class="font-semibold text-xs mb-2" style="color:var(--text-muted)">
                        <i class="ph ph-info"></i> Only completed orders can be returned.
                    </p>
                    <p class="text-xs" style="color:var(--text-muted)">Keyboard shortcut: <kbd class="px-1.5 py-0.5 rounded border text-[10px]" style="border-color:var(--border)">F4</kbd> to open this panel</p>
                </div>
            </div>

            {{-- Step 2: Order Found, Select Items --}}
            <div x-show="returnStep===2 && returnOrder" class="space-y-4">
                {{-- Order summary --}}
                <div class="p-4 rounded-xl flex items-start justify-between gap-3"
                     style="background:rgb(var(--brand-500) / 0.06);border:1px solid rgb(var(--brand-500) / 0.15);">
                    <div>
                        <p class="font-bold text-sm" style="color:var(--text-primary)" x-text="returnOrder?.order?.order_number"></p>
                        <p class="text-xs" style="color:var(--text-muted)"
                           x-text="(returnOrder?.order?.customer_name || 'Walk-in') + ' · ' + returnOrder?.order?.created_at"></p>
                        <p class="text-xs font-semibold text-crystal-600 dark:text-crystal-400 mt-1"
                           x-text="formatCurrency(returnOrder?.order?.total)"></p>
                    </div>
                    <button @click="returnStep=1; returnOrder=null; returnSearch=''; returnError='';"
                            class="btn-outline btn-sm flex-shrink-0">← Back</button>
                </div>

                {{-- Items --}}
                <div class="space-y-2">
                    <p class="text-xs font-semibold" style="color:var(--text-muted)">SELECT ITEMS TO RETURN</p>
                    <template x-for="(item, idx) in returnOrder?.items ?? []" :key="item.id">
                        <div class="p-4 rounded-xl border transition-all"
                             :class="returnSelected[idx]?.checked ? 'ring-1 ring-rose-400' : ''"
                             style="border-color:var(--border);">
                            <div class="flex items-start gap-3">
                                <input type="checkbox" :id="'rchk'+idx" x-model="returnSelected[idx].checked"
                                       @change="returnSelected[idx].checked ? returnSelected[idx].qty=1 : returnSelected[idx].qty=0"
                                       class="mt-0.5 w-4 h-4 accent-rose-500">
                                <div class="flex-1">
                                    <label :for="'rchk'+idx" class="cursor-pointer">
                                        <p class="font-semibold text-sm" style="color:var(--text-primary)" x-text="item.product_name"></p>
                                        <p class="text-xs" style="color:var(--text-muted)"
                                           x-text="'Ordered: '+item.quantity+' · Returnable: '+item.returnable_quantity+' · '+formatCurrency(item.unit_price)+' each'"></p>
                                    </label>
                                    <div x-show="returnSelected[idx]?.checked" class="grid grid-cols-3 gap-2 mt-3">
                                        <div>
                                            <label class="text-[10px] font-semibold mb-1 block" style="color:var(--text-muted)">Qty</label>
                                            <input type="number" x-model.number="returnSelected[idx].qty"
                                                   :max="item.returnable_quantity" min="1"
                                                   class="input-crystal py-1.5 text-sm">
                                        </div>
                                        <div>
                                            <label class="text-[10px] font-semibold mb-1 block" style="color:var(--text-muted)">Condition</label>
                                            <select x-model="returnSelected[idx].condition" class="input-crystal py-1.5 text-sm">
                                                <option value="good">✅ Good</option>
                                                <option value="damaged">💥 Damaged</option>
                                                <option value="defective">⚠️ Defective</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="text-[10px] font-semibold mb-1 block" style="color:var(--text-muted)">Disposition</label>
                                            <select x-model="returnSelected[idx].disposition" class="input-crystal py-1.5 text-sm">
                                                <option value="restock">📦 Restock</option>
                                                <option value="damaged_stock">⚠️ Damage Stock</option>
                                                <option value="dispose">🗑️ Dispose</option>
                                                <option value="vendor_return">🚚 Vendor Return</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <p class="font-bold text-sm text-rose-500 flex-shrink-0"
                                   x-text="formatCurrency(item.unit_price * (returnSelected[idx]?.qty||0))"></p>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Reason + Refund method --}}
                <div x-show="returnHasSelection" class="space-y-3">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="text-xs font-semibold mb-1.5 block" style="color:var(--text-muted)">Return Reason *</label>
                            <select x-model="returnReason" class="input-crystal">
                                <option value="">Select reason…</option>
                                <option value="defective">⚠️ Defective Item</option>
                                <option value="wrong_item">📦 Wrong Item</option>
                                <option value="customer_changed_mind">🤷 Changed Mind</option>
                                <option value="damaged_in_transit">💥 Damaged in Transit</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-semibold mb-1.5 block" style="color:var(--text-muted)">Refund Method *</label>
                            <select x-model="returnRefundMethod" class="input-crystal">
                                <option value="cash">💵 Cash</option>
                                <option value="card">💳 Card</option>
                                <option value="store_credit">🎁 Store Credit</option>
                                <option value="bank_transfer">🏦 Bank Transfer</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="text-xs font-semibold mb-1.5 block" style="color:var(--text-muted)">Notes</label>
                        <input type="text" x-model="returnNotes" placeholder="Optional notes…" class="input-crystal">
                    </div>
                    <div class="p-3 rounded-xl flex justify-between items-center font-bold"
                         style="background:rgb(var(--danger) / 0.08);border:1px solid rgb(var(--danger) / 0.2);">
                        <span style="color:var(--text-primary)">Total Refund</span>
                        <span class="text-rose-500 text-lg" x-text="formatCurrency(returnTotalRefund)"></span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Panel Footer --}}
        <div class="px-5 py-4 border-t flex-shrink-0" style="border-color:var(--border);" x-show="returnStep===2">
            <button @click="submitReturn()"
                    :disabled="!returnHasSelection || !returnReason || returnSubmitting"
                    class="btn-crystal w-full btn-lg flex items-center justify-center gap-2"
                    :class="(!returnHasSelection||!returnReason||returnSubmitting) ? 'opacity-50 cursor-not-allowed' : ''">
                <i class="ph ph-arrow-counter-clockwise" x-show="!returnSubmitting" style="font-size:18px;"></i>
                <i class="ph ph-circle-notch animate-spin" x-show="returnSubmitting" style="font-size:18px;"></i>
                <span x-text="returnSubmitting ? 'Processing…' : 'Process Return — '+formatCurrency(returnTotalRefund)"></span>
            </button>
        </div>
    </div>
    {{-- Backdrop --}}
    <div x-show="showReturnPanel" @click="closeReturnPanel()"
         class="fixed inset-0 z-40 bg-black/40 backdrop-blur-sm"></div>

    {{-- Hidden return form --}}
    <form id="returnForm" method="POST" action="{{ route('returns.store') }}" style="display:none;">
        @csrf
        <div id="returnFormFields"></div>
    </form>

    {{-- ══════ TRADITIONAL CASHIER MODE: full-width, no product grid ══════ --}}
    @if($posMode === 'keyboard')
    <div class="flex flex-col flex-1 gap-3 min-h-0">

        {{-- ─ Scanner / Search Input Bar ─ --}}
        <div class="glass-card p-4">
            <div class="flex items-center gap-3">
                <div class="flex-shrink-0 w-10 h-10 rounded-xl flex items-center justify-center" style="background:rgb(var(--brand-600) / 0.12);">
                    <i class="ph ph-barcode" style="font-size:22px;color:rgb(var(--brand-600));"></i>
                </div>
                <div class="relative flex-1">
                    <input type="text"
                           x-ref="scanInput"
                           x-model="scanQuery"
                           @input="searchScan()"
                           @keydown.enter.prevent="addByScan()"
                           @keydown.escape="scanQuery=''; scanResults=[];"
                           placeholder="Scan barcode or type SKU / product name — press Enter to add to cart"
                           class="input-crystal py-3 text-base font-mono w-full pr-32"
                           autocomplete="off" spellcheck="false">
                    <span x-show="scanResults.length===1 && scanQuery.length>0"
                          class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] px-2 py-0.5 rounded font-mono"
                          style="background:rgb(var(--success) / 0.12);color:rgb(var(--success));">↵ Enter to add</span>
                    {{-- Autocomplete Dropdown --}}
                    <div x-show="scanQuery.length > 0 && scanResults.length > 1"
                         @click.outside="scanResults=[]"
                         class="absolute left-0 right-0 top-full mt-1 rounded-xl border shadow-2xl z-50 overflow-hidden max-h-72 overflow-y-auto"
                         style="background:var(--bg-card);border-color:var(--border);">
                        <template x-for="(p, idx) in scanResults" :key="p.id">
                            <div class="flex items-center gap-3 px-4 py-2.5 cursor-pointer border-b transition-colors"
                                 style="border-color:var(--border);"
                                 :class="idx===scanHighlight ? 'bg-crystal-50 dark:bg-crystal-900/10' : 'hover:bg-gray-50 dark:hover:bg-white/5'"
                                 @click="if(canSell(p)){addToCart(p); scanQuery=''; scanResults=[];}">
                                <div class="w-9 h-9 rounded-lg flex-shrink-0 overflow-hidden flex items-center justify-center" style="background:rgb(var(--brand-500) / 0.1);">
                                    <template x-if="p.image"><img :src="p.image" class="w-9 h-9 object-cover rounded-lg"></template>
                                    <template x-if="!p.image"><i class="ph" :class="p.is_service ? 'ph-hand-heart' : 'ph-cube'" style="font-size:15px;color:rgb(var(--brand-600));opacity:0.6;"></i></template>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="font-semibold text-sm truncate" style="color:var(--text-primary)" x-text="p.name"></p>
                                    <p class="text-xs font-mono" style="color:var(--text-muted)" x-text="p.sku + ' · ' + formatCurrency(p.price)"></p>
                                </div>
                                <span class="badge flex-shrink-0 ml-2"
                                      :class="stockClass(p)"
                                      x-text="p.is_service ? 'Service' : (p.stock<=0?'Out of stock':p.stock+' pcs')"></span>
                            </div>
                        </template>
                    </div>
                </div>
                <div class="flex-shrink-0 hidden lg:flex items-center gap-1 text-[11px] font-mono" style="color:var(--text-muted);">
                    <kbd class="px-1.5 py-0.5 rounded border" style="border-color:var(--border)">F1</kbd> pay
                    <kbd class="px-1.5 py-0.5 rounded border ml-1" style="border-color:var(--border)">F2</kbd> clear
                    <kbd class="px-1.5 py-0.5 rounded border ml-1" style="border-color:var(--border)">F3</kbd> focus
                </div>
            </div>
        </div>

        {{-- ─ Cart Table + Summary ─ --}}
        <div class="flex flex-col md:flex-row gap-3 md:gap-4 flex-1 min-h-0">

            {{-- Wide Cart Items Table --}}
            <div class="glass-card flex-1 flex flex-col overflow-hidden min-w-0">
                <div class="px-4 py-3 border-b flex items-center justify-between flex-shrink-0" style="border-color:var(--border)">
                    <span class="font-bold text-sm flex items-center gap-2" style="color:var(--text-primary)">
                        <i class="ph ph-shopping-cart" style="font-size:16px;color:rgb(var(--brand-600));"></i>
                        Cart
                        <span x-text="'('+cart.length+' items)'" class="font-normal text-xs" style="color:var(--text-muted)"></span>
                    </span>
                    <button x-show="cart.length>0" @click="clearCart()" class="btn-danger btn-sm flex items-center gap-1">
                        <i class="ph ph-trash" style="font-size:13px;"></i> Clear
                    </button>
                </div>

                {{-- Empty cart state --}}
                <div x-show="cart.length===0" class="flex flex-col items-center justify-center flex-1 gap-3 py-10">
                    <i class="ph ph-barcode" style="font-size:64px;color:var(--text-muted);opacity:0.2;"></i>
                    <p class="font-semibold" style="color:var(--text-muted)">Cart is empty</p>
                    <p class="text-sm" style="color:var(--text-muted)">Scan a barcode or type SKU / name in the search bar above</p>
                </div>

                {{-- Wide cart table --}}
                <div x-show="cart.length>0" class="flex-1 overflow-y-auto overflow-x-auto">
                    <table class="w-full min-w-[640px]">
                        <thead class="sticky top-0 z-10" style="background:var(--bg-card);">
                            <tr class="text-xs font-semibold border-b" style="color:var(--text-muted);border-color:var(--border);">
                                <th class="text-left px-4 py-2.5 w-8">#</th>
                                <th class="text-left px-3 py-2.5">Product</th>
                                <th class="text-left px-3 py-2.5 font-mono">SKU</th>
                                <th class="text-right px-3 py-2.5">Unit Price</th>
                                <th class="text-center px-3 py-2.5 w-32">Qty</th>
                                <th class="text-center px-3 py-2.5 w-40">Discount</th>
                                <th class="text-right px-3 py-2.5">Total</th>
                                <th class="w-10 px-3 py-2.5"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(item, idx) in cart" :key="item.productId+'-'+item.batchId">
                                <tr class="border-b hover:bg-gray-50 dark:hover:bg-white/[0.02] transition-colors"
                                    style="border-color:var(--border);">
                                    <td class="px-4 py-3 text-xs font-mono" style="color:var(--text-muted)" x-text="idx+1"></td>
                                    <td class="px-3 py-3">
                                        <p class="font-semibold text-sm" style="color:var(--text-primary)" x-text="item.name"></p>
                                    </td>
                                    <td class="px-3 py-3 font-mono text-xs" style="color:var(--text-muted)" x-text="item.sku"></td>
                                    <td class="px-3 py-3 text-right text-sm font-semibold text-crystal-600 dark:text-crystal-400" x-text="formatCurrency(item.price)"></td>
                                    <td class="px-3 py-3">
                                        <div class="flex items-center justify-center gap-1">
                                            <button @click="changeQty(idx,-1)"
                                                    class="w-7 h-7 rounded-lg flex items-center justify-center font-bold text-sm"
                                                    style="background:rgb(var(--danger) / 0.1);color:rgb(var(--danger));">−</button>
                                            <input type="number" inputmode="numeric" min="1" step="1" :value="item.qty"
                                                   @focus="$event.target.select()"
                                                   @change="setQty(idx, $event.target.value); $event.target.value = item.qty"
                                                   @keydown.enter.prevent="$event.target.blur()"
                                                   class="w-14 text-center font-bold text-sm rounded-lg px-1 py-1 outline-none"
                                                   style="background:rgb(var(--brand-500) / 0.08);border:1px solid rgb(var(--brand-500) / 0.2);color:var(--text-primary)">
                                            <button @click="changeQty(idx,1)"
                                                    class="w-7 h-7 rounded-lg flex items-center justify-center font-bold text-sm"
                                                    style="background:rgb(var(--success) / 0.1);color:rgb(var(--success));">+</button>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3">
                                        <div class="flex items-center justify-center gap-1">
                                            <input type="number" x-model.number="item.discount" min="0" step="0.01"
                                                   class="w-16 text-xs rounded-lg px-2 py-1 outline-none text-right"
                                                   style="background:rgb(var(--brand-500) / 0.08);border:1px solid rgb(var(--brand-500) / 0.2);color:var(--text-primary)"
                                                   @change="recalculate()">
                                            <select x-model="item.discountType"
                                                    class="text-xs rounded-lg px-1 py-1 outline-none"
                                                    style="background:rgb(var(--brand-500) / 0.08);border:1px solid rgb(var(--brand-500) / 0.2);color:var(--text-primary)"
                                                    @change="recalculate()">
                                                <option value="fixed">Rs</option>
                                                <option value="percent">%</option>
                                            </select>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 text-right font-bold text-sm text-crystal-600 dark:text-crystal-400"
                                        x-text="formatCurrency(getItemTotal(item))"></td>
                                    <td class="px-3 py-3">
                                        <button @click="removeItem(idx)"
                                                class="w-7 h-7 rounded-lg flex items-center justify-center"
                                                style="background:rgb(var(--danger) / 0.1);color:rgb(var(--danger));">
                                            <i class="ph ph-x" style="font-size:12px;"></i>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Summary Sidebar --}}
            <div class="flex flex-col gap-3 w-full md:w-72 flex-shrink-0">

                {{-- Customer Search --}}
                <div class="glass-card p-3">
                    <div class="flex gap-2 items-center">
                        <i class="ph ph-users" style="font-size:18px;color:var(--text-muted);"></i>
                        <input type="text"
                               x-model="customerSearch"
                               @input.debounce.300ms="searchCustomers()"
                               @focus="showCustomerDropdown=true"
                               placeholder="Customer (optional)…"
                               class="input-crystal py-2 flex-1 text-sm">
                        <button x-show="selectedCustomer" @click="clearCustomer()" class="btn-danger btn-sm">✕</button>
                    </div>
                    <div x-show="showCustomerDropdown && customerResults.length>0"
                         @click.outside="showCustomerDropdown=false"
                         class="mt-2 rounded-xl overflow-hidden border" style="border-color:var(--border);background:var(--bg-card);">
                        <template x-for="c in customerResults" :key="c.id">
                            <div class="px-3 py-2 cursor-pointer hover:bg-crystal-50 dark:hover:bg-crystal-900/20 flex items-center gap-2"
                                 @click="selectCustomer(c)">
                                <div class="text-xs">
                                    <p class="font-semibold" style="color:var(--text-primary)" x-text="c.name"></p>
                                    <p style="color:var(--text-muted)" x-text="c.phone + ' · ' + c.loyalty_points + ' pts'"></p>
                                </div>
                            </div>
                        </template>
                    </div>
                    <div x-show="selectedCustomer" class="mt-2 px-3 py-2 rounded-xl flex items-center gap-2"
                         style="background:rgb(var(--brand-500) / 0.08);border:1px solid rgb(var(--brand-500) / 0.2);">
                        <div class="text-xs flex-1">
                            <p class="font-semibold text-crystal-700 dark:text-crystal-300" x-text="selectedCustomer?.name"></p>
                            <p style="color:var(--text-muted)" x-text="(selectedCustomer?.loyalty_points??0)+' loyalty pts'"></p>
                        </div>
                    </div>
                </div>

                {{-- Totals + Payment --}}
                <div class="glass-card p-5 flex flex-col gap-3 flex-1">
                    <div class="space-y-2.5">
                        <div class="flex justify-between text-sm" style="color:var(--text-muted)">
                            <span>Subtotal</span>
                            <span x-text="formatCurrency(subtotal)"></span>
                        </div>
                        <div class="flex justify-between text-sm" style="color:var(--text-muted)" x-show="totalItemDiscount>0">
                            <span>Item Discounts</span>
                            <span class="text-rose-500" x-text="'− '+formatCurrency(totalItemDiscount)"></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-sm flex-1" style="color:var(--text-muted)">Cart Discount</span>
                            <input type="number" x-model.number="cartDiscount" min="0" step="0.01"
                                   class="w-16 text-xs rounded-lg px-2 py-1 outline-none text-right"
                                   style="background:rgb(var(--brand-500) / 0.08);border:1px solid rgb(var(--brand-500) / 0.2);color:var(--text-primary)"
                                   @change="recalculate()">
                            <select x-model="cartDiscountType"
                                    class="text-xs rounded-lg px-1 py-1 outline-none"
                                    style="background:rgb(var(--brand-500) / 0.08);border:1px solid rgb(var(--brand-500) / 0.2);color:var(--text-primary)"
                                    @change="recalculate()">
                                <option value="fixed">Rs</option>
                                <option value="percent">%</option>
                            </select>
                        </div>
                        <div class="space-y-1" x-show="promotions.length>0">
                    <div class="flex items-center gap-2">
                        <span class="text-sm flex-1" style="color:var(--text-muted)">🏷️ Promotion</span>
                        <select x-model="promotionId" class="text-xs rounded-lg px-1 py-1 outline-none" style="background:rgb(var(--brand-500) / 0.08);border:1px solid rgb(var(--brand-500) / 0.2);color:var(--text-primary);max-width:180px">
                            <option value="">None</option>
                            <template x-for="p in promotions" :key="p.id">
                                <option :value="String(p.id)" x-text="p.name + (p.code ? ' (' + p.code + ')' : '')"></option>
                            </template>
                        </select>
                    </div>
                    <div class="flex justify-between text-sm" x-show="promoOk && totalPromoDiscount>0">
                        <span class="text-emerald-600">Promotion discount</span>
                        <span class="text-rose-500" x-text="'− '+formatCurrency(totalPromoDiscount)"></span>
                    </div>
                    <p class="text-[11px] text-amber-600" x-show="promotionId && !promoOk && promoMessage" x-text="promoMessage"></p>
                </div>
                <div class="flex justify-between text-sm" style="color:var(--text-muted)" x-show="taxAmount>0">
                            <span>Tax ({{ $settings['tax_rate'] ?? 0 }}%)</span>
                            <span x-text="formatCurrency(taxAmount)"></span>
                        </div>
                        <div class="border-t pt-3 flex justify-between items-baseline" style="border-color:var(--border)">
                            <span class="font-bold text-base" style="color:var(--text-primary)">TOTAL</span>
                            <span class="font-bold text-2xl text-crystal-600 dark:text-crystal-400" x-text="formatCurrency(grandTotal)"></span>
                        </div>
                    </div>

                    <button @click="openPaymentModal()"
                            :disabled="cart.length===0"
                            class="btn-crystal btn-lg w-full flex items-center justify-center gap-2 mt-auto"
                            :class="cart.length===0 ? 'opacity-50 cursor-not-allowed' : ''">
                        <i class="ph ph-credit-card" style="font-size:18px;"></i>
                        Process Payment
                        <kbd class="text-[10px] opacity-50 font-mono">F1</kbd>
                    </button>
                </div>

            </div>{{-- /Summary --}}
        </div>{{-- /Cart + Summary --}}
    </div>{{-- /Traditional Mode --}}

    @else
    {{-- ══════ VISUAL GRID MODE: product grid + cart sidebar ══════ --}}

    {{-- ─ Product Panel (phone: "Products" tab) ─ --}}
    <div class="flex flex-col flex-1 min-w-0 gap-3" :class="mobileTab==='cart' ? 'max-md:hidden' : ''">
        <div class="glass-card p-3 flex flex-wrap gap-2 items-center">
            <div class="relative flex-1 min-w-40 max-md:w-full max-md:flex-none">
                <i class="ph ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2" style="font-size:16px;color:var(--text-muted);"></i>
                <input type="text"
                       x-model.debounce.300ms="search"
                       @input="loadProducts()"
                       placeholder="Search products or SKU…"
                       class="input-crystal pl-9 py-2">
            </div>
            <div class="flex gap-1.5 md:flex-wrap max-md:w-full max-md:overflow-x-auto no-scrollbar [&>*]:flex-shrink-0">
                <button @click="selectedCategory=null; loadProducts()"
                        :class="selectedCategory===null ? 'btn-crystal btn-sm' : 'btn-outline btn-sm'">All</button>
                @foreach($categories as $cat)
                <button @click="selectedCategory={{ $cat->id }}; loadProducts()"
                        :class="selectedCategory==={{ $cat->id }} ? 'btn-crystal btn-sm' : 'btn-outline btn-sm'">
                    {{ $cat->name }}
                </button>
                @endforeach
            </div>
        </div>

        <div class="glass-card flex-1 md:overflow-y-auto p-3">
            <div x-show="loading" class="flex items-center justify-center h-40">
                <i class="ph ph-circle-notch animate-spin" style="font-size:32px;color:var(--text-muted);"></i>
            </div>
            <div x-show="!loading && products.length===0" class="flex flex-col items-center justify-center h-40 gap-2">
                <i class="ph ph-magnifying-glass" style="font-size:40px;color:var(--text-muted);opacity:0.4;"></i>
                <p class="text-sm" style="color:var(--text-muted)">No products found</p>
            </div>
            <div x-show="!loading" class="pos-product-grid">
                <template x-for="p in products" :key="p.id">
                    <div class="product-card"
                         :class="canSell(p) ? '' : 'out-of-stock'"
                         @click="canSell(p) && addToCart(p)">
                        <div class="w-full h-20 rounded-xl overflow-hidden flex items-center justify-center flex-shrink-0"
                             style="background:rgb(var(--brand-500) / 0.08);">
                            <template x-if="p.image">
                                <img :src="p.image" class="w-full h-20 object-cover rounded-xl">
                            </template>
                            <template x-if="!p.image">
                                <i class="ph" :class="p.is_service ? 'ph-hand-heart' : 'ph-cube'" style="font-size:30px;color:rgb(var(--brand-600));opacity:0.6;"></i>
                            </template>
                        </div>
                        <div>
                            <p class="font-semibold text-xs leading-tight truncate" style="color:var(--text-primary)" x-text="p.name"></p>
                            <p class="text-[10px] font-mono" style="color:var(--text-muted)" x-text="p.sku"></p>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-bold text-sm text-crystal-600 dark:text-crystal-400" x-text="formatCurrency(p.price)"></span>
                            <span class="badge" :class="stockClass(p)"
                                  x-text="p.is_service ? 'Service' : (p.stock<=0?'Out':p.stock+' pcs')"></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- ── RIGHT: Cart Sidebar ── --}}
    <div class="flex flex-col w-full md:w-96 flex-shrink-0 gap-3" :class="mobileTab==='products' ? 'max-md:hidden' : ''">

        {{-- Customer Selector --}}
        <div class="glass-card p-3">
            <div class="flex gap-2 items-center">
                <i class="ph ph-users" style="font-size:20px;color:var(--text-muted);"></i>
                <input type="text"
                       x-model="customerSearch"
                       @input.debounce.300ms="searchCustomers()"
                       @focus="showCustomerDropdown=true"
                       placeholder="Search customer (optional)…"
                       class="input-crystal py-2 flex-1">
                <button x-show="selectedCustomer" @click="clearCustomer()"
                        class="btn-danger btn-sm">✕</button>
            </div>
            {{-- Customer dropdown --}}
            <div x-show="showCustomerDropdown && customerResults.length>0"
                 @click.outside="showCustomerDropdown=false"
                 class="mt-2 rounded-xl overflow-hidden border"
                 style="border-color:var(--border);background:var(--bg-card);">
                <template x-for="c in customerResults" :key="c.id">
                    <div class="px-3 py-2 cursor-pointer hover:bg-crystal-50 dark:hover:bg-crystal-900/20 flex items-center gap-2"
                         @click="selectCustomer(c)">
                        <span x-text="c.tier==='platinum'?'💎':c.tier==='gold'?'🥇':c.tier==='silver'?'🥈':'🥉'"></span>
                        <div class="text-xs">
                            <p class="font-semibold" style="color:var(--text-primary)" x-text="c.name"></p>
                            <p style="color:var(--text-muted)" x-text="c.phone + ' • ' + c.loyalty_points + ' pts'"></p>
                        </div>
                    </div>
                </template>
            </div>
            {{-- Selected customer --}}
            <div x-show="selectedCustomer" class="mt-2 px-3 py-2 rounded-xl flex items-center gap-2"
                 style="background:rgb(var(--brand-500) / 0.08);border:1px solid rgb(var(--brand-500) / 0.2);">
                <span class="text-lg" x-text="selectedCustomer?.tier==='platinum'?'⭐':selectedCustomer?.tier==='gold'?'G':selectedCustomer?.tier==='silver'?'S':'B'"></span>
                <div class="flex-1 text-xs">
                    <p class="font-semibold text-crystal-700 dark:text-crystal-300" x-text="selectedCustomer?.name"></p>
                    <p style="color:var(--text-muted)" x-text="(selectedCustomer?.loyalty_points??0) + ' loyalty points'"></p>
                </div>
            </div>
        </div>

        {{-- Cart Items --}}
        <div class="glass-card flex-1 flex flex-col overflow-hidden">
            <div class="px-4 py-3 border-b flex items-center justify-between" style="border-color:var(--border)">
                <span class="font-bold text-sm flex items-center gap-2" style="color:var(--text-primary)"><i class="ph ph-shopping-cart" style="font-size:16px;"></i> Cart <span x-text="'('+cart.length+' items)'" class="font-normal" style="color:var(--text-muted)"></span></span>
                <button x-show="cart.length>0" @click="clearCart()" class="btn-danger btn-sm flex items-center gap-1"><i class="ph ph-trash" style="font-size:13px;"></i> Clear</button>
            </div>

            <div class="flex-1 overflow-y-auto p-3 space-y-2">
                <div x-show="cart.length===0" class="flex flex-col items-center justify-center h-32 gap-2">
                    <i class="ph ph-shopping-cart" style="font-size:40px;color:var(--text-muted);opacity:0.5;"></i>
                    <p class="text-xs" style="color:var(--text-muted)">Cart is empty. Add products.</p>
                </div>
                <template x-for="(item, idx) in cart" :key="item.productId+item.batchId">
                    <div class="cart-item">
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-xs truncate" style="color:var(--text-primary)" x-text="item.name"></p>
                            <p class="text-[10px]" style="color:var(--text-muted)" x-text="formatCurrency(item.price) + ' each'"></p>
                            {{-- Inline discount --}}
                            <div class="flex items-center gap-1 mt-1">
                                <span class="text-[10px]" style="color:var(--text-muted)">Disc:</span>
                                <input type="number"
                                       x-model.number="item.discount"
                                       min="0" step="0.01"
                                       class="w-14 text-[10px] rounded px-1.5 py-0.5 outline-none"
                                       style="background:rgb(var(--brand-500) / 0.08);border:1px solid rgb(var(--brand-500) / 0.2);color:var(--text-primary)"
                                       @change="recalculate()">
                                <select x-model="item.discountType"
                                        class="text-[10px] rounded px-1 py-0.5 outline-none"
                                        style="background:rgb(var(--brand-500) / 0.08);border:1px solid rgb(var(--brand-500) / 0.2);color:var(--text-primary)"
                                        @change="recalculate()">
                                    <option value="fixed">$</option>
                                    <option value="percent">%</option>
                                </select>
                            </div>
                        </div>
                        <div class="flex flex-col items-end gap-1">
                            <p class="font-bold text-xs text-crystal-600 dark:text-crystal-400"
                               x-text="formatCurrency(getItemTotal(item))"></p>
                            <div class="flex items-center gap-1">
                                <button @click="changeQty(idx,-1)"
                                        class="w-6 h-6 rounded-lg flex items-center justify-center text-xs font-bold transition-colors hover:bg-rose-100 dark:hover:bg-rose-900/30"
                                        style="background:rgb(var(--danger) / 0.1);color:rgb(var(--danger));">−</button>
                                <input type="number" inputmode="numeric" min="1" step="1" :value="item.qty"
                                       @focus="$event.target.select()"
                                       @change="setQty(idx, $event.target.value); $event.target.value = item.qty"
                                       @keydown.enter.prevent="$event.target.blur()"
                                       class="w-14 text-center text-xs font-bold rounded-lg px-1 py-1 outline-none"
                                       style="background:rgb(var(--brand-500) / 0.08);border:1px solid rgb(var(--brand-500) / 0.2);color:var(--text-primary)">
                                <button @click="changeQty(idx,1)"
                                        class="w-6 h-6 rounded-lg flex items-center justify-center text-xs font-bold transition-colors hover:bg-emerald-100 dark:hover:bg-emerald-900/30"
                                        style="background:rgb(var(--success) / 0.1);color:rgb(var(--success));">+</button>
                                <button @click="removeItem(idx)"
                                        class="w-6 h-6 rounded-lg flex items-center justify-center ml-1"
                                        style="background:rgb(var(--danger) / 0.1);color:rgb(var(--danger));">✕</button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Totals --}}
            <div class="border-t p-4 space-y-1.5" style="border-color:var(--border)">
                <div class="flex justify-between text-xs" style="color:var(--text-muted)">
                    <span>Subtotal</span>
                    <span x-text="formatCurrency(subtotal)"></span>
                </div>
                <div class="flex justify-between text-xs" style="color:var(--text-muted)" x-show="totalItemDiscount>0">
                    <span>Item Discounts</span>
                    <span class="text-rose-500" x-text="'− '+formatCurrency(totalItemDiscount)"></span>
                </div>
                {{-- Cart-level discount --}}
                <div class="flex items-center gap-2 py-1">
                    <span class="text-xs flex-1" style="color:var(--text-muted)">Cart Discount</span>
                    <input type="number" x-model.number="cartDiscount" min="0" step="0.01"
                           class="w-16 text-xs rounded-lg px-2 py-1 outline-none text-right"
                           style="background:rgb(var(--brand-500) / 0.08);border:1px solid rgb(var(--brand-500) / 0.2);color:var(--text-primary)"
                           @change="recalculate()">
                    <select x-model="cartDiscountType"
                            class="text-xs rounded-lg px-1 py-1 outline-none"
                            style="background:rgb(var(--brand-500) / 0.08);border:1px solid rgb(var(--brand-500) / 0.2);color:var(--text-primary)"
                            @change="recalculate()">
                        <option value="fixed">$</option>
                        <option value="percent">%</option>
                    </select>
                </div>
                <div class="space-y-1" x-show="promotions.length>0">
                    <div class="flex items-center gap-2">
                        <span class="text-xs flex-1" style="color:var(--text-muted)">🏷️ Promotion</span>
                        <select x-model="promotionId" class="text-xs rounded-lg px-1 py-1 outline-none" style="background:rgb(var(--brand-500) / 0.08);border:1px solid rgb(var(--brand-500) / 0.2);color:var(--text-primary);max-width:180px">
                            <option value="">None</option>
                            <template x-for="p in promotions" :key="p.id">
                                <option :value="String(p.id)" x-text="p.name + (p.code ? ' (' + p.code + ')' : '')"></option>
                            </template>
                        </select>
                    </div>
                    <div class="flex justify-between text-xs" x-show="promoOk && totalPromoDiscount>0">
                        <span class="text-emerald-600">Promotion discount</span>
                        <span class="text-rose-500" x-text="'− '+formatCurrency(totalPromoDiscount)"></span>
                    </div>
                    <p class="text-[11px] text-amber-600" x-show="promotionId && !promoOk && promoMessage" x-text="promoMessage"></p>
                </div>
                <div class="flex justify-between text-xs" style="color:var(--text-muted)" x-show="taxAmount>0">
                    <span>Tax ({{ $settings['tax_rate'] ?? 0 }}%)</span>
                    <span x-text="formatCurrency(taxAmount)"></span>
                </div>
                <div class="flex justify-between font-bold text-base pt-2 border-t" style="border-color:var(--border);">
                    <span style="color:var(--text-primary)">Total</span>
                    <span class="text-crystal-600 dark:text-crystal-400" x-text="formatCurrency(grandTotal)"></span>
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="px-4 pb-4 grid grid-cols-2 gap-2">
                <button @click="openPaymentModal()"
                        :disabled="cart.length===0"
                        class="btn-crystal btn-lg col-span-2"
                        :class="cart.length===0 ? 'opacity-50 cursor-not-allowed':''">
                    <i class="ph ph-credit-card" style="font-size:16px;"></i> Process Payment
                    <span class="kbd-hint text-xs opacity-60 ml-1">(F1)</span>
                </button>
                <button @click="holdBill()"
                        :disabled="cart.length===0"
                        class="btn-outline py-2 text-sm flex items-center justify-center gap-1"
                        :class="cart.length===0 ? 'opacity-50 cursor-not-allowed':''"
                        title="Hold Bill (F7)">
                    ⏸️ Hold
                    <span class="kbd-hint text-xs opacity-50">(F7)</span>
                </button>
                <button @click="recallBill()"
                        class="btn-outline py-2 text-sm flex items-center justify-center gap-1 relative"
                        title="Recall Held Bill (F8)">
                    ↩ Recall
                    <span x-show="heldBills.length>0"
                          class="absolute -top-1 -right-1 w-4 h-4 rounded-full text-white text-xs flex items-center justify-center font-bold"
                          style="background:rgb(var(--warning));" x-text="heldBills.length"></span>
                    <span class="kbd-hint text-xs opacity-50">(F8)</span>
                </button>
                <button @click="showShortcutHelp=true" class="btn-outline py-1.5 text-xs col-span-2 max-md:hidden" style="opacity:0.5;">
                    ⌨️ Keyboard Shortcuts (F12 / ?)
                </button>
            </div>
        </div>
    </div>{{-- /Cart Sidebar --}}

    {{-- ─ Phone checkout bar: switch between Products and Cart, then pay ─ --}}
    <div class="md:hidden fixed left-0 right-0 bottom-0 z-40 px-3 pt-2"
         style="padding-bottom:calc(10px + env(safe-area-inset-bottom));background:var(--bg-card);border-top:1px solid var(--border);box-shadow:0 -6px 24px rgba(0,0,0,.25);">
        <div class="flex items-center gap-2">
            <button type="button" x-show="mobileTab==='cart'" @click="mobileTab='products'; window.scrollTo({top:0})"
                    class="btn-outline py-3 px-4 flex items-center gap-1"><i class="ph ph-squares-four"></i> Items</button>
            <button type="button" x-show="mobileTab==='products'" @click="mobileTab='cart'; window.scrollTo({top:0})"
                    class="flex-1 flex items-center justify-between gap-3 rounded-2xl px-4 py-3"
                    style="background:rgb(var(--brand-500) / 0.1);border:1px solid rgb(var(--brand-500) / 0.25);">
                <span class="flex items-center gap-2 font-semibold text-sm" style="color:var(--text-primary)">
                    <span class="relative">
                        <i class="ph ph-shopping-cart" style="font-size:22px;"></i>
                        <span x-show="cartCount>0" x-text="cartCount"
                              class="absolute -top-2 -right-3 min-w-[18px] h-[18px] px-1 rounded-full text-[10px] font-bold text-white flex items-center justify-center"
                              style="background:rgb(var(--brand-600));"></span>
                    </span>
                    <span class="ml-2">View cart</span>
                </span>
                <span class="font-bold text-base text-crystal-600 dark:text-crystal-400" x-text="formatCurrency(grandTotal)"></span>
            </button>
            <button type="button" x-show="mobileTab==='cart'" @click="openPaymentModal()" :disabled="cart.length===0"
                    class="btn-crystal flex-1 py-3 flex items-center justify-center gap-2 font-bold"
                    :class="cart.length===0 ? 'opacity-50' : ''">
                <i class="ph ph-credit-card"></i> Pay <span x-text="formatCurrency(grandTotal)"></span>
            </button>
        </div>
    </div>

    @endif{{-- /mode --}}


    <div x-show="showPaymentModal" class="modal-overlay" x-transition>
        <div class="modal-box max-w-lg">
            <div class="modal-header">
                <h2 class="font-bold text-lg flex items-center gap-2" style="color:var(--text-primary)"><i class="ph ph-credit-card" style="font-size:18px;"></i> Process Payment</h2>
                <button @click="showPaymentModal=false" class="text-2xl leading-none hover:opacity-60 transition">✕</button>
            </div>
            <div class="modal-body space-y-5">

                {{-- Order Summary --}}
                <div class="rounded-xl p-4 space-y-1.5" style="background:rgb(var(--brand-500) / 0.06);border:1px solid rgb(var(--brand-500) / 0.15);">
                    <div class="flex justify-between text-sm" style="color:var(--text-muted)">
                        <span>Items (<span x-text="cart.length"></span>)</span>
                        <span x-text="formatCurrency(subtotal)"></span>
                    </div>
                    <div class="flex justify-between text-sm" style="color:var(--text-muted)" x-show="totalItemDiscount+totalPromoDiscount+cartDiscountAmount>0">
                        <span>Discount</span>
                        <span class="text-rose-500" x-text="'− '+formatCurrency(totalItemDiscount+totalPromoDiscount+cartDiscountAmount)"></span>
                    </div>
                    <div class="flex justify-between text-sm" style="color:var(--text-muted)" x-show="taxAmount>0">
                        <span>Tax</span>
                        <span x-text="formatCurrency(taxAmount)"></span>
                    </div>
                    <div class="flex justify-between font-bold text-xl pt-2 border-t" style="border-color:rgb(var(--brand-500) / 0.2);">
                        <span style="color:var(--text-primary)">Total</span>
                        <span class="text-crystal-600 dark:text-crystal-400" x-text="formatCurrency(grandTotal)"></span>
                    </div>
                </div>

                {{-- Payment Methods --}}
                <div>
                    <p class="text-sm font-semibold mb-3" style="color:var(--text-primary)">Payment Methods <span class="text-xs font-normal" style="color:var(--text-muted)">(split payments allowed)</span></p>

                    <div class="space-y-2">
                        <template x-for="(pmt, i) in payments" :key="i">
                            <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                                <div class="grid grid-cols-4 gap-1.5 w-full sm:w-auto sm:flex-1">
                                    <button class="pay-btn" :class="pmt.method==='cash'?'selected':''" @click="pmt.method='cash'">
                                        💵<span>Cash</span>
                                    </button>
                                    <button class="pay-btn" :class="pmt.method==='card'?'selected':''" @click="pmt.method='card'">
                                        💳<span>Card</span>
                                    </button>
                                    <button class="pay-btn" :class="pmt.method==='digital_wallet'?'selected':''" @click="pmt.method='digital_wallet'">
                                        📱<span>Wallet</span>
                                    </button>
                                    <button class="pay-btn" :class="pmt.method==='bank_transfer'?'selected':''" @click="pmt.method='bank_transfer'">
                                        🏦<span>Bank</span>
                                    </button>
                                </div>
                                <input type="number"
                                       x-model.number="pmt.amount"
                                       min="0" step="0.01"
                                       placeholder="Amount"
                                       class="input-crystal flex-1 sm:flex-none sm:w-28 py-2 text-right">
                                <button x-show="payments.length>1" @click="payments.splice(i,1)"
                                        class="btn-danger btn-sm flex-shrink-0">✕</button>
                            </div>
                        </template>
                    </div>

                    <button @click="payments.push({method:'cash',amount:0})"
                            class="btn-outline btn-sm mt-2">+ Add Payment Method</button>
                </div>

                {{-- Card reference --}}
                <template x-if="payments.some(p=>p.method==='card')">
                    <div class="flex gap-3">
                        <input type="text" x-model="cardLastFour" maxlength="4" placeholder="Last 4 digits"
                               class="input-crystal flex-1 py-2">
                        <input type="text" x-model="cardReference" placeholder="Transaction ref (optional)"
                               class="input-crystal flex-1 py-2">
                    </div>
                </template>

                {{-- Notes --}}
                <textarea x-model="orderNotes" rows="2" placeholder="Order notes (optional)…"
                          class="input-crystal"></textarea>

                {{-- Payment Summary --}}
                <div class="rounded-xl p-4 space-y-1.5" style="background:rgb(var(--success) / 0.06);border:1px solid rgb(var(--success) / 0.2);">
                    <div class="flex justify-between text-sm font-semibold" style="color:var(--text-primary)">
                        <span>Amount Paid</span>
                        <span x-text="formatCurrency(totalPaid)" :class="totalPaid>=grandTotal?'text-emerald-500':'text-rose-500'"></span>
                    </div>
                    <div class="flex justify-between text-sm font-semibold" style="color:var(--text-primary)" x-show="totalPaid>grandTotal">
                        <span>💚 Change</span>
                        <span class="text-emerald-500 font-bold" x-text="formatCurrency(totalPaid-grandTotal)"></span>
                    </div>
                    <div class="flex justify-between text-sm" style="color:var(--text-muted)" x-show="totalPaid<grandTotal">
                        <span>⚠️ Remaining</span>
                        <span class="text-rose-500" x-text="formatCurrency(grandTotal-totalPaid)"></span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button @click="showPaymentModal=false" class="btn-outline">Cancel</button>
                <button @click="processOrder(true)"
                        x-show="totalPaid<grandTotal"
                        :disabled="processing"
                        class="btn-warning whitespace-nowrap"
                        title="Save the invoice as unpaid / part-paid and collect the balance later">
                    ⏳ Pending
                </button>
                <button @click="processOrder()"
                        :disabled="totalPaid<grandTotal || processing"
                        class="btn-success btn-lg whitespace-nowrap"
                        :class="(totalPaid<grandTotal||processing)?'opacity-50 cursor-not-allowed':''">
                    <span x-show="!processing">✅ Complete Sale</span>
                    <span x-show="processing">⏳ Processing…</span>
                </button>
            </div>
        </div>
    </div>

    {{-- ══════════════════════ RECEIPT MODAL ══════════════════════ --}}
    <div x-show="showReceipt" class="modal-overlay" x-transition>
        <div class="modal-box max-w-sm">
            <div class="modal-header">
                <h2 class="font-bold text-lg" style="color:var(--text-primary)">🧾 Receipt</h2>
                <button @click="showReceipt=false; resetPOS()" class="text-2xl leading-none hover:opacity-60">✕</button>
            </div>
            <div class="modal-body">
                <style>
                    #receipt { background:white; color:#171717; }
                    #receipt h2 { background:#090909; color:#edc62e; padding:20px 10px; border-bottom:3px solid #d9b62b; }
                    #receipt hr { border:0 !important; border-top:1px solid #d9b62b !important; }
                    #receipt table { border-collapse:collapse; }
                    #receipt th { background:#090909; color:#edc62e; padding:10px 5px; }
                    #receipt td { padding:10px 5px; border:1px solid #ddd; }
                    #receipt tbody tr:nth-child(even) { background:#f3f3f3; }
                    #receipt div > p[style*="font-size:15px"] { background:#fff5cc; padding:12px 6px; border-top:2px solid #d9b62b; }
                    @media print { #receipt { print-color-adjust:exact; -webkit-print-color-adjust:exact; } }
                </style>
                @if(str_starts_with($settings['shop_name'] ?? '', 'RBL'))
                <div style="background:#090909;text-align:center;padding:12px;"><img src="{{ asset('images/rbl-logo.svg') }}" alt="RBL Marketing Agency" style="height:100px;margin:auto;"></div>
                @endif
                <div id="receipt" x-html="receiptHtml"></div>
                @if(!empty($settings['bank_account_number']))
                <div style="padding:12px;background:#fffbea;color:#171717;border:1px solid #d9b62b;font-size:11px;">
                    <strong>BANK PAYMENT DETAILS</strong><br>
                    {{ $settings['bank_name'] ?? '' }}<br>
                    {{ $settings['bank_account_name'] ?? '' }}<br>
                    {{ $settings['bank_account_number'] }}
                </div>
                @endif
            </div>
            <div class="px-5 pt-3 flex gap-2" x-show="lastOrderId > 0">
                <a :href="`/orders/${lastOrderId}/invoice`" target="_blank" class="btn-outline flex-1 justify-center">📄 A4 Invoice</a>
                <a :href="`/orders/${lastOrderId}/invoice/pdf`" class="btn-outline flex-1 justify-center">⬇️ Invoice PDF</a>
            </div>
            <div class="modal-footer flex gap-2">
                <button @click="window.print()" class="btn-crystal flex-1">🖨️ Print</button>
                <button @click="sendWhatsApp()" class="btn-success flex-1 flex items-center justify-center gap-2"
                        style="background:#25d366;color:#fff;border:none;"
                        x-show="lastOrderId > 0">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                    WhatsApp
                </button>
                <button @click="showReceipt=false; resetPOS()" class="btn-success flex-1">✅ New Sale</button>
            </div>
        </div>
    </div>

    {{-- ══ WhatsApp & Hold buttons on receipt ══ --}}
    {{-- See modal-footer replacement above --}}

    {{-- ══ Keyboard Shortcut Help Overlay ══ --}}
    <div x-show="showShortcutHelp" class="modal-overlay" x-transition @click.self="showShortcutHelp=false">
        <div class="modal-box max-w-lg">
            <div class="modal-header">
                <h2 class="font-bold text-lg flex items-center gap-2" style="color:var(--text-primary)">⌨️ Keyboard Shortcuts</h2>
                <button @click="showShortcutHelp=false" class="text-2xl leading-none hover:opacity-60">✕</button>
            </div>
            <div class="modal-body">
                <div class="grid grid-cols-2 gap-2 text-sm">
                    @php
                    $shortcuts = [
                        ['F1','Process Payment'],['F2','Clear Cart'],['F3','Focus Scanner'],
                        ['F4','Open Returns Panel'],['F5','Focus Customer'],['F6','Quick Discount'],
                        ['F7','Hold Current Bill'],['F8','Recall Held Bill'],['F9','Toggle POS Mode'],
                        ['F12 / ?','Show This Help'],['Ctrl+W','WhatsApp Last Receipt'],
                        ['Esc','Close Modal / Panel'],
                    ];
                    @endphp
                    @foreach($shortcuts as [$key, $desc])
                    <div class="flex items-center gap-3 p-2 rounded-lg" style="background:rgb(var(--brand-500) / 0.05);border:1px solid rgb(var(--brand-500) / 0.1);">
                        <kbd class="px-2 py-1 rounded text-xs font-mono font-bold flex-shrink-0"
                             style="background:rgb(var(--brand-500) / 0.15);color:rgb(var(--brand-600))">{{ $key }}</kbd>
                        <span style="color:var(--text-primary)">{{ $desc }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer">
                <button @click="showShortcutHelp=false" class="btn-crystal w-full">Got it!</button>
            </div>
        </div>
    </div>

    {{-- ══ Quick Discount Modal ══ --}}
    <div x-show="showQuickDiscount" class="modal-overlay" x-transition @click.self="showQuickDiscount=false">
        <div class="modal-box max-w-sm">
            <div class="modal-header">
                <h2 class="font-bold text-lg" style="color:var(--text-primary)">🏷️ Quick Cart Discount</h2>
                <button @click="showQuickDiscount=false" class="text-2xl leading-none hover:opacity-60">✕</button>
            </div>
            <div class="modal-body space-y-4">
                <div class="flex gap-3">
                    <input type="number" x-model.number="cartDiscount" min="0" step="0.01" x-ref="quickDiscountInput"
                           class="input-crystal flex-1 py-3 text-lg text-center" placeholder="0.00">
                    <select x-model="cartDiscountType" class="input-crystal py-3 w-24">
                        <option value="fixed">{{ $settings['currency_symbol'] ?? 'Rs.' }}</option>
                        <option value="percent">%</option>
                    </select>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    @foreach([5,10,15,20,25,50] as $pct)
                    <button type="button" @click="cartDiscount={{ $pct }}; cartDiscountType='percent'; recalculate()"
                            class="btn-outline py-2 text-sm">{{ $pct }}%</button>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer">
                <button @click="cartDiscount=0; cartDiscountType='fixed'; recalculate(); showQuickDiscount=false" class="btn-outline flex-1">Clear</button>
                <button @click="showQuickDiscount=false; recalculate()" class="btn-crystal flex-1">✅ Apply</button>
            </div>
        </div>
    </div>

    {{-- ══ Held Bills Panel ══ --}}
    <div x-show="showHeldBills" class="modal-overlay" x-transition @click.self="showHeldBills=false">
        <div class="modal-box max-w-lg">
            <div class="modal-header">
                <h2 class="font-bold text-lg flex items-center gap-2" style="color:var(--text-primary)">
                    ⏸️ Held Bills
                    <span class="badge badge-warning" x-text="heldBills.length + ' held'"></span>
                </h2>
                <button @click="showHeldBills=false" class="text-2xl leading-none hover:opacity-60">✕</button>
            </div>
            <div class="modal-body space-y-3">
                <p x-show="heldBills.length===0" class="text-center py-8 text-sm" style="color:var(--text-muted)">No held bills. Use F7 to hold the current bill.</p>
                <template x-for="(bill, idx) in heldBills" :key="idx">
                    <div class="p-4 rounded-xl border flex items-center gap-3" style="border-color:var(--border);background:var(--bg-card);">
                        <div class="flex-1">
                            <p class="font-bold text-sm" style="color:var(--text-primary)" x-text="'Bill #'+(idx+1)+' — '+(bill.customer || 'Walk-in')"></p>
                            <p class="text-xs" style="color:var(--text-muted)" x-text="bill.items.length + ' items — Held at ' + bill.heldAt"></p>
                        </div>
                        <p class="font-bold" style="color:rgb(var(--brand-600))" x-text="formatCurrency(bill.total)"></p>
                        <button @click="recallBillAt(idx)" class="btn-crystal btn-sm">↩ Recall</button>
                        <button @click="heldBills.splice(idx,1); saveHeldBills()" class="btn-danger btn-sm">🗑</button>
                    </div>
                </template>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function posTerminal() {
    return {
        // Mode
        posMode: '{{ $posMode ?? "visual" }}',

        // Visual mode state
        products: [],
        loading: true,
        search: '',
        selectedCategory: null,

        // Keyboard/scanner mode state
        scanQuery: '',
        scanResults: [],
        scanLoading: false,
        scanHighlight: -1,
        scanCategory: null,

        // Customer
        customerSearch: '',
        customerResults: [],
        showCustomerDropdown: false,
        selectedCustomer: null,

        // Phone layout: which tab is showing (products / cart)
        mobileTab: 'products',
        get cartCount() { return this.cart.reduce((n, i) => n + (+i.qty || 0), 0); },

        // Cart
        cart: [],
        cartDiscount: 0,
        cartDiscountType: 'fixed',

        // Promotions (worked out by the server; see PromotionCalculator)
        promotions: @json($promotions),
        promotionId: '',
        promoMap: {},
        promoOk: false,
        promoMessage: '',
        promoSeq: 0,

        // Payment modal
        showPaymentModal: false,
        payments: [{ method: 'cash', amount: 0 }],
        cardLastFour: '',
        cardReference: '',
        orderNotes: '',
        processing: false,

        // Receipt
        showReceipt: false,
        receiptHtml: '',
        lastOrderId: 0,
        lastOrderNumber: '',
        lastCustomerPhone: '',

        // Bill Hold / Recall
        heldBills: [],
        showHeldBills: false,

        // UI extras
        showShortcutHelp: false,
        showQuickDiscount: false,

        // Returns panel
        showReturnPanel: false,
        returnStep: 1,
        returnSearch: '',
        returnSearching: false,
        returnError: '',
        returnOrder: null,
        returnSelected: [],
        returnReason: '',
        returnNotes: '',
        returnRefundMethod: 'cash',
        returnSubmitting: false,

        get returnHasSelection() {
            return this.returnSelected.some(s => s.checked && s.qty > 0);
        },
        get returnTotalRefund() {
            if (!this.returnOrder) return 0;
            return (this.returnOrder.items || []).reduce((sum, item, i) => {
                if (this.returnSelected[i]?.checked) {
                    return sum + item.unit_price * (this.returnSelected[i].qty || 0);
                }
                return sum;
            }, 0);
        },

        // Config
        taxRate: {{ (float) ($settings['tax_rate'] ?? 0) }},
        taxEnabled: {{ ($settings['tax_enabled'] ?? '0') === '1' ? 'true' : 'false' }},
        currencySymbol: '{{ $settings['currency_symbol'] ?? 'Rs.' }}',

        // Computed
        get subtotal() {
            return this.cart.reduce((sum, item) => sum + item.price * item.qty, 0);
        },
        get totalItemDiscount() {
            return this.cart.reduce((sum, item) => sum + this.unitDiscount(item) * item.qty, 0);
        },
        get totalPromoDiscount() {
            return this.cart.reduce((sum, item) => sum + this.promoUnit(item) * item.qty, 0);
        },
        get cartDiscountAmount() {
            const raw = parseFloat(this.cartDiscount) || 0;
            const amt = this.cartDiscountType === 'percent' ? this.subtotal * raw / 100 : raw;
            // Never more than what is left after item and promotion discounts.
            const left = Math.max(0, this.subtotal - this.totalItemDiscount - this.totalPromoDiscount);
            return Math.round(Math.min(Math.max(0, amt), left) * 100) / 100;
        },
        get taxableAmount() {
            return Math.max(0, this.subtotal - this.totalItemDiscount - this.totalPromoDiscount - this.cartDiscountAmount);
        },
        get taxAmount() {
            return this.taxEnabled ? Math.round(this.taxableAmount * this.taxRate / 100 * 100) / 100 : 0;
        },
        get grandTotal() {
            return Math.round((this.taxableAmount + this.taxAmount) * 100) / 100;
        },
        get totalPaid() {
            return this.payments.reduce((s, p) => s + (parseFloat(p.amount)||0), 0);
        },

        init() {
            // Load held bills from localStorage
            const saved = localStorage.getItem('pos_held_bills');
            if (saved) { try { this.heldBills = JSON.parse(saved); } catch{} }

            // Re-check the promotion whenever the cart, customer or promotion changes.
            let promoTimer;
            const recheck = () => { clearTimeout(promoTimer); promoTimer = setTimeout(() => this.refreshPromotion(), 250); };
            this.$watch('cart', recheck);
            this.$watch('selectedCustomer', recheck);
            this.$watch('promotionId', recheck);

            if (this.posMode === 'visual') {
                this.loadProducts();
            } else {
                this.scanResults = [];
                this.loading = false;
                this.$nextTick(() => {
                    if (this.$refs.scanInput) this.$refs.scanInput.focus();
                });
            }
        },

        async loadProducts() {
            this.loading = true;
            const params = new URLSearchParams();
            if (this.search) params.set('search', this.search);
            if (this.selectedCategory) params.set('category_id', this.selectedCategory);
            const res  = await fetch(`{{ route('pos.products') }}?${params}`);
            this.products = await res.json();
            this.loading  = false;
        },

        async searchScan() {
            const params = new URLSearchParams();
            if (this.scanQuery) params.set('search', this.scanQuery);
            if (this.scanCategory) params.set('category_id', this.scanCategory);
            this.scanLoading = true;
            const res = await fetch(`{{ route('pos.products') }}?${params}`);
            this.scanResults = await res.json();
            this.scanHighlight = this.scanResults.length === 1 ? 0 : -1;
            this.scanLoading = false;
        },

        addByScan() {
            if (this.scanResults.length === 0) return;
            // Exact SKU match first, then single result, then first result
            const q = this.scanQuery.trim().toLowerCase();
            const exact = this.scanResults.find(p => p.sku?.toLowerCase() === q);
            const target = exact || (this.scanResults.length === 1 ? this.scanResults[0] : null);
            if (target) {
                if (this.canSell(target)) {
                    this.addToCart(target);
                    this.scanQuery = '';
                    this.scanResults = [];
                    this.scanHighlight = -1;
                    this.$nextTick(() => this.$refs.scanInput && this.$refs.scanInput.focus());
                } else {
                    // flash out-of-stock
                    this.$refs.scanInput && this.$refs.scanInput.select();
                }
            }
        },

        // Services have no stock and can always be sold.
        canSell(p) { return p.is_service || p.stock > 0; },
        stockClass(p) {
            if (p.is_service) return 'badge-info';
            return p.stock<=0 ? 'badge-danger' : p.stock<=5 ? 'badge-warning' : 'badge-success';
        },

        addToCart(product) {
            if (navigator.vibrate && window.matchMedia('(max-width: 767.98px)').matches) navigator.vibrate(15);
            const existing = this.cart.find(i => i.productId === product.id && i.batchId === product.batch_id);
            if (existing) {
                if (existing.qty < existing.stock) existing.qty++;
            } else {
                this.cart.push({
                    productId: product.id,
                    batchId:   product.batch_id,
                    isService: !!product.is_service,
                    name:      product.name,
                    sku:       product.sku,
                    price:     product.price,
                    stock:     product.is_service ? Infinity : product.stock,
                    qty:       1,
                    discount:  0,
                    discountType: 'fixed',
                });
            }
        },

        changeQty(idx, delta) {
            const item = this.cart[idx];
            const newQty = item.qty + delta;
            if (newQty <= 0) this.cart.splice(idx, 1);
            else if (newQty <= item.stock) item.qty = newQty;
        },

        // Typed quantity: whole number, at least 1, no more than the stock left.
        setQty(idx, value) {
            const item = this.cart[idx];
            let qty = parseInt(value, 10);
            if (!Number.isFinite(qty) || qty < 1) qty = 1;
            if (qty > item.stock) {
                qty = item.stock;
                alert(`Only ${item.stock} in stock for ${item.name}.`);
            }
            item.qty = qty;
        },

        removeItem(idx) { this.cart.splice(idx, 1); },

        clearCart() {
            if (confirm('Clear cart?')) {
                this.cart = [];
                this.cartDiscount = 0;
                this.cartDiscountType = 'fixed';
                this.clearPromotion();
                this.selectedCustomer = null;
                this.customerSearch = '';
                this.scanQuery = '';
                this.scanResults = [];
                this.$nextTick(() => this.$refs.scanInput && this.$refs.scanInput.focus());
            }
        },

        recalculate() { /* reactive — nothing needed */ },

        // Discount per unit: blank counts as 0, never below 0 or above the price.
        unitDiscount(item) {
            const raw = parseFloat(item.discount) || 0;
            const d = item.discountType === 'percent' ? item.price * raw / 100 : raw;
            return Math.round(Math.min(Math.max(0, d), item.price) * 100) / 100;
        },

        getItemTotal(item) {
            return Math.max(0, (item.price - this.unitDiscount(item) - this.promoUnit(item)) * item.qty);
        },

        itemKey(item) { return item.productId + '-' + item.batchId; },
        promoUnit(item) { return this.promoMap[this.itemKey(item)] || 0; },

        clearPromotion() {
            this.promotionId = '';
            this.promoMap = {};
            this.promoOk = false;
            this.promoMessage = '';
        },

        // Ask the server what the chosen promotion takes off this cart.
        async refreshPromotion() {
            const seq = ++this.promoSeq;
            if (!this.promotionId || this.cart.length === 0) {
                this.promoMap = {}; this.promoOk = false; this.promoMessage = '';
                return;
            }
            try {
                const res = await fetch('{{ route('pos.promotion-preview') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json', 'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: JSON.stringify({
                        promotion_id: this.promotionId,
                        customer_id:  this.selectedCustomer?.id ?? null,
                        items: this.cart.map(i => ({
                            product_id: i.productId, quantity: i.qty,
                            unit_price: i.price, discount_amount: this.unitDiscount(i),
                        })),
                    }),
                });
                const data = await res.json();
                if (seq !== this.promoSeq) return; // a newer check is running
                const map = {};
                if (res.ok && data.ok) {
                    Object.entries(data.discounts || {}).forEach(([idx, d]) => {
                        const item = this.cart[idx];
                        if (item) map[this.itemKey(item)] = +d;
                    });
                }
                this.promoMap = map;
                this.promoOk = !!(res.ok && data.ok);
                this.promoMessage = data.message || 'Could not apply the promotion.';
            } catch {
                if (seq !== this.promoSeq) return;
                this.promoMap = {}; this.promoOk = false;
                this.promoMessage = 'Could not check the promotion. Check the connection.';
            }
        },

        async searchCustomers() {
            if (this.selectedCustomer && this.customerSearch !== this.selectedCustomer.name) {
                this.selectedCustomer = null;
            }
            if (this.customerSearch.length < 2) { this.customerResults = []; return; }
            const res = await fetch(`/customers/search?q=${encodeURIComponent(this.customerSearch)}`,{
                headers: {'X-Requested-With': 'XMLHttpRequest'}
            });
            this.customerResults = await res.json();
            this.showCustomerDropdown = true;
        },

        selectCustomer(c) {
            this.selectedCustomer  = c;
            this.customerSearch    = c.name;
            this.showCustomerDropdown = false;
            this.customerResults   = [];
        },

        clearCustomer() {
            this.selectedCustomer = null;
            this.customerSearch   = '';
        },

        async openPaymentModal() {
            if (this.cart.length === 0) return;
            await this.refreshPromotion();
            this.payments = [{ method: 'cash', amount: this.grandTotal }];
            this.showPaymentModal = true;
        },

        async processOrder(pending = false) {
            if (this.processing) return;
            if (!pending && this.totalPaid < this.grandTotal) return;
            if (pending && !this.selectedCustomer) {
                alert('Select a customer from the list first, so you know who owes the balance.');
                return;
            }
            if (!this.selectedCustomer && this.customerSearch.trim()
                && !confirm(`"${this.customerSearch.trim()}" was typed but not picked from the list, so it will not be saved on the invoice.\n\nContinue as a walk-in sale?`)) {
                return;
            }
            this.processing = true;

            const items = this.cart.map(i => ({
                product_id:         i.productId,
                batch_id:           i.batchId,
                product_name:       i.name,
                product_sku:        i.sku,
                quantity:           i.qty,
                unit_price:         i.price,
                discount_amount:    this.unitDiscount(i),
                promotion_discount: this.promoUnit(i),
            }));

            const body = {
                items,
                payments:     this.payments.filter(p => Number(p.amount) > 0).map(p => p.method === 'card'
                                  ? { ...p, card_last_four: this.cardLastFour || null, reference: this.cardReference || null }
                                  : p),
                pending:      pending,
                cart_discount: this.cartDiscountAmount,
                promotion_id: this.promoOk ? this.promotionId : null,
                customer_id:  this.selectedCustomer?.id ?? null,
                notes:        this.orderNotes,
                card_last_four: this.cardLastFour || null,
                _token: document.querySelector('meta[name=csrf-token]').content,
            };

            try {
                const res  = await fetch('{{ route('pos.order') }}', {
                    method: 'POST',
                    headers: { 'Content-Type':'application/json','Accept':'application/json' },
                    body: JSON.stringify(body),
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.success) {
                    this.showPaymentModal = false;
                    await this.showOrderReceipt(data);
                } else if (res.status === 419) {
                    alert('❌ Your session expired. Reload the page and try again (the cart is kept if you Hold it first).');
                } else {
                    const first = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                    alert('❌ ' + (first || data.message || 'Could not process order (error ' + res.status + ')'));
                }
            } catch (e) {
                alert('❌ Network error. Please try again.');
            } finally {
                this.processing = false;
            }
        },

        async showOrderReceipt(data) {
            const shopName = '{{ $settings['shop_name'] ?? 'My Shop' }}';
            // Names come from user-entered data, so escape them before building HTML.
            const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
            const symbol   = esc(this.currencySymbol);
            const now      = new Date().toLocaleString();
            let html = `
                <div style="text-align:center;padding:16px 8px;">
                    <h2 style="font-size:18px;font-weight:bold;margin-bottom:4px;">${shopName}</h2>
                    <p style="font-size:11px;color:#888;">{{ $settings['shop_address'] ?? '' }}</p>
                    <p style="font-size:11px;color:#888;">Tel: {{ $settings['shop_phone'] ?? '' }}</p>
                    <hr style="margin:10px 0;border:dashed 1px #ccc;"/>
                    <p style="font-size:12px;"><strong>Order:</strong> ${esc(data.order_number)}</p>
                    <p style="font-size:11px;color:#888;">${now}</p>
                    ${this.selectedCustomer ? '<p style="font-size:11px;color:#888;">Customer: '+esc(this.selectedCustomer.name)+'</p>' : ''}
                    <hr style="margin:10px 0;border:dashed 1px #ccc;"/>
                    <table style="width:100%;font-size:11px;text-align:left;">
                        <thead><tr><th>Item</th><th>Qty</th><th style="text-align:right">Total</th></tr></thead>
                        <tbody>`;
            this.cart.forEach(item => {
                html += `<tr><td>${esc(item.name)}</td><td>${esc(item.qty)}</td><td style="text-align:right">${symbol}${this.getItemTotal(item).toFixed(2)}</td></tr>`;
            });
            html += `</tbody></table>
                    <hr style="margin:10px 0;border:dashed 1px #ccc;"/>
                    <div style="font-size:12px;text-align:right;padding:0 4px;">
                        <p>Subtotal: ${symbol}${this.subtotal.toFixed(2)}</p>
                        ${this.totalItemDiscount+this.totalPromoDiscount+this.cartDiscountAmount>0?'<p>Discount: -'+symbol+(this.totalItemDiscount+this.totalPromoDiscount+this.cartDiscountAmount).toFixed(2)+'</p>':''}
                        ${this.taxAmount>0?'<p>Tax: '+symbol+this.taxAmount.toFixed(2)+'</p>':''}
                        <p style="font-size:15px;font-weight:bold;margin-top:6px;">TOTAL: ${symbol}${data.total.toFixed(2)}</p>
                        ${data.change>0?'<p style="color:green;">Change: '+symbol+data.change.toFixed(2)+'</p>':''}
                        ${data.status==='pending'?'<p style="color:#d97706;font-weight:bold;">PENDING – Balance due: '+symbol+Number(data.balance_due).toFixed(2)+'</p>':''}
                    </div>
                    <hr style="margin:10px 0;border:dashed 1px #ccc;"/>
                    <p style="font-size:11px;color:#888;">{{ $settings['receipt_footer'] ?? 'Thank you for your purchase! 🙏' }}</p>
                </div>`;
            this.receiptHtml = html;
            this.showReceipt = true;
            this.lastOrderId = data.order_id;
            this.lastOrderNumber = data.order_number;
            this.lastCustomerPhone = this.selectedCustomer?.phone || '';
        },

        // ── WhatsApp Receipt ──────────────────────────────────────
        async sendWhatsApp() {
            if (!this.lastOrderId) return;
            try {
                const res = await fetch(`/whatsapp/receipt/${this.lastOrderId}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                const url = data.phone ? data.wa_url : data.wa_url_no_phone;
                window.open(url, '_blank');
            } catch(e) {
                alert('Could not generate WhatsApp receipt.');
            }
        },

        // ── Bill Hold / Recall ────────────────────────────────────
        holdBill() {
            if (this.cart.length === 0) { alert('Cart is empty — nothing to hold.'); return; }
            this.heldBills.push({
                cart: JSON.parse(JSON.stringify(this.cart)),
                cartDiscount: this.cartDiscount,
                cartDiscountType: this.cartDiscountType,
                customer: this.selectedCustomer?.name || null,
                customerId: this.selectedCustomer?.id || null,
                customerObj: this.selectedCustomer ? JSON.parse(JSON.stringify(this.selectedCustomer)) : null,
                promotionId: this.promotionId,
                total: this.grandTotal,
                heldAt: new Date().toLocaleTimeString(),
            });
            this.saveHeldBills();
            this.cart = [];
            this.cartDiscount = 0;
            this.clearPromotion();
            this.selectedCustomer = null;
            this.customerSearch = '';
            this.$nextTick(() => this.$refs.scanInput && this.$refs.scanInput.focus());
            // Flash message
            const msg = document.createElement('div');
            msg.textContent = '⏸️ Bill held! Press F8 to recall.';
            msg.style.cssText = 'position:fixed;bottom:24px;left:50%;transform:translateX(-50%);background:rgb(var(--brand-600));color:#fff;padding:10px 24px;border-radius:12px;font-weight:bold;z-index:9999;font-size:14px;';
            document.body.appendChild(msg);
            setTimeout(() => msg.remove(), 2500);
        },

        recallBill() {
            if (this.heldBills.length === 0) { alert('No held bills.'); return; }
            if (this.heldBills.length === 1) { this.recallBillAt(0); return; }
            this.showHeldBills = true;
        },

        recallBillAt(idx) {
            if (this.cart.length > 0 && !confirm('Current cart will be replaced. Continue?')) return;
            const bill = this.heldBills[idx];
            // JSON turns a service's unlimited stock (Infinity) into null.
            this.cart = bill.cart.map(i => ({ ...i, stock: (i.isService || i.stock === null) ? Infinity : i.stock }));
            this.cartDiscount = bill.cartDiscount;
            this.cartDiscountType = bill.cartDiscountType;
            this.selectedCustomer = bill.customerObj || (bill.customerId ? { id: bill.customerId, name: bill.customer } : null);
            this.customerSearch = this.selectedCustomer?.name || '';
            this.promotionId = bill.promotionId || '';
            this.heldBills.splice(idx, 1);
            this.saveHeldBills();
            this.showHeldBills = false;
        },

        saveHeldBills() {
            localStorage.setItem('pos_held_bills', JSON.stringify(this.heldBills));
        },

        // ── Toggle POS Mode ───────────────────────────────────────
        async togglePosMode() {
            const newMode = this.posMode === 'visual' ? 'keyboard' : 'visual';
            // Update via settings API or just reload with a hint
            window.location.href = '{{ route('pos.index') }}';
        },

        // ── Global keyboard handler ───────────────────────────────
        handleKeydown(e) {
            if (e.key === '?' && !e.ctrlKey && !e.altKey) {
                const active = document.activeElement;
                const isInput = active && ['INPUT','TEXTAREA','SELECT'].includes(active.tagName);
                if (!isInput) { this.showShortcutHelp = !this.showShortcutHelp; e.preventDefault(); }
            }
        },

        resetPOS() {
            this.mobileTab = 'products';
            this.cart = [];
            this.cartDiscount = 0;
            this.cartDiscountType = 'fixed';
            this.clearPromotion();
            this.selectedCustomer = null;
            this.customerSearch = '';
            this.payments = [{ method:'cash', amount:0 }];
            this.orderNotes = '';
            this.cardLastFour = '';
            this.cardReference = '';
            this.receiptHtml = '';
            this.loadProducts();
        },

        formatCurrency(val) {
            return this.currencySymbol + (parseFloat(val)||0).toFixed(2);
        },

        // ── Returns Panel Methods ──────────────────────────────────
        closeReturnPanel() {
            this.showReturnPanel = false;
            this.returnStep = 1;
            this.returnOrder = null;
            this.returnSearch = '';
            this.returnError = '';
            this.returnSelected = [];
            this.returnReason = '';
            this.returnNotes = '';
            this.returnSubmitting = false;
        },

        async searchReturnOrder() {
            if (!this.returnSearch.trim()) return;
            this.returnSearching = true;
            this.returnError = '';
            this.returnOrder = null;
            try {
                const res = await fetch(`{{ route('returns.search-order') }}?order_number=${encodeURIComponent(this.returnSearch.trim())}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (data.error || res.status !== 200) {
                    this.returnError = data.error || 'Order not found or cannot be returned.';
                } else {
                    this.returnOrder = data;
                    this.returnSelected = (data.items || []).map(() => ({
                        checked: false, qty: 1, condition: 'good', disposition: 'restock', reason: ''
                    }));
                    this.returnStep = 2;
                }
            } catch {
                this.returnError = 'Network error. Please try again.';
            }
            this.returnSearching = false;
        },

        submitReturn() {
            if (!this.returnHasSelection || !this.returnReason || this.returnSubmitting) return;
            this.returnSubmitting = true;

            const items = (this.returnOrder.items || [])
                .map((item, i) => ({ ...item, ...this.returnSelected[i] }))
                .filter(i => i.checked && i.qty > 0);

            const form = document.getElementById('returnForm');
            const container = document.getElementById('returnFormFields');
            container.innerHTML = '';

            const add = (name, val) => {
                const inp = document.createElement('input');
                inp.type = 'hidden'; inp.name = name; inp.value = val;
                container.appendChild(inp);
            };

            add('order_id', this.returnOrder.order.id);
            add('reason', this.returnReason);
            add('notes', this.returnNotes);
            add('refund_payments[0][method]', this.returnRefundMethod);
            add('refund_payments[0][amount]', this.returnTotalRefund.toFixed(2));

            items.forEach((item, idx) => {
                add(`items[${idx}][order_item_id]`, item.id);
                add(`items[${idx}][product_id]`, item.product_id);
                add(`items[${idx}][batch_id]`, item.batch_id || '');
                add(`items[${idx}][quantity]`, item.qty);
                add(`items[${idx}][unit_price]`, item.unit_price);
                add(`items[${idx}][refund_amount]`, (item.unit_price * item.qty).toFixed(2));
                add(`items[${idx}][condition]`, item.condition);
                add(`items[${idx}][disposition]`, item.disposition);
                add(`items[${idx}][reason]`, item.reason || '');
                add(`items[${idx}][product_name]`, item.product_name);
            });

            form.submit();
        },
    };
}
</script>
<style>
@media print {
    #app-root > * { display:none !important; }
    .modal-overlay,
    .modal-box { display:block !important; position:static !important; background:white !important; box-shadow:none !important; max-height:none !important; }
    .modal-header button, .modal-footer { display:none !important; }
}
</style>
@endpush
