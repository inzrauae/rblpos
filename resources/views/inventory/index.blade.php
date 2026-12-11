@extends('layouts.app')
@section('title','Inventory')
@section('page_title','📦 Inventory')
@section('page_subtitle','Stock levels, values & adjustments')

@section('content')
<div class="space-y-5" x-data="inventoryPage()">

    {{-- Summary Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="stat-card">
            <div class="flex justify-between items-center"><span style="font-size:12px;color:var(--text-muted);font-weight:600;">TOTAL ITEMS</span><span class="text-2xl">📦</span></div>
            <div class="text-2xl font-bold" style="color:var(--text-primary)">{{ number_format($totalItems) }}</div>
        </div>
        <div class="stat-card">
            <div class="flex justify-between items-center"><span style="font-size:12px;color:var(--text-muted);font-weight:600;">STOCK VALUE (COST)</span><span class="text-2xl">💵</span></div>
            <div class="text-2xl font-bold text-crystal-600">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($totalValue, 2) }}</div>
        </div>
        <div class="stat-card">
            <div class="flex justify-between items-center"><span style="font-size:12px;color:var(--text-muted);font-weight:600;">RETAIL VALUE</span><span class="text-2xl">💰</span></div>
            <div class="text-2xl font-bold text-emerald-600">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($retailValue, 2) }}</div>
        </div>
        <div class="stat-card">
            <div class="flex justify-between items-center"><span style="font-size:12px;color:var(--text-muted);font-weight:600;">LOW / OUT OF STOCK</span><span class="text-2xl">⚠️</span></div>
            <div class="text-2xl font-bold text-rose-600">{{ $lowStock }} / {{ $outOfStock }}</div>
        </div>
    </div>

    {{-- Table with adjustment button --}}
    <div class="glass-card overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b" style="border-color:var(--border)">
            <h3 class="font-bold text-sm" style="color:var(--text-primary)">📋 All Stock</h3>
            <div class="flex gap-2">
                <input type="text" x-model="search" placeholder="🔍 Filter…" class="input-crystal py-1.5 w-48">
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Active Batch</th>
                        <th>Stock</th>
                        <th>Cost Value</th>
                        <th>Retail Value</th>
                        <th>Status</th>
                        <th>Adjust</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($products as $product)
                    <tr x-show="!search || '{{ strtolower($product->name) }}'.includes(search.toLowerCase())">
                        <td>
                            <div>
                                <p class="font-semibold text-sm">{{ $product->name }}</p>
                                <p class="text-xs" style="color:var(--text-muted)">{{ $product->sku }}</p>
                            </div>
                        </td>
                        <td><span class="badge badge-crystal text-xs">{{ $product->category->icon }} {{ $product->category->name }}</span></td>
                        <td class="font-mono text-xs">{{ $product->currentBatch()?->batch_number ?? '—' }}</td>
                        <td>
                            <span class="font-bold text-base">{{ $product->total_stock }}</span>
                        </td>
                        <td class="text-sm">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($product->total_stock * ($product->currentBatch()?->cost_price ?? 0), 2) }}</td>
                        <td class="text-sm font-bold text-crystal-600 dark:text-crystal-400">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($product->total_stock * ($product->current_price ?? 0), 2) }}</td>
                        <td>
                            @if($product->is_out_of_stock)<span class="badge badge-danger">❌ Out</span>
                            @elseif($product->is_low_stock)<span class="badge badge-warning">⚠️ Low</span>
                            @else<span class="badge badge-success">✅ OK</span>@endif
                        </td>
                        <td>
                            <button class="btn-crystal btn-sm"
                                    @click="openAdjust({{ $product->id }}, '{{ addslashes($product->name) }}', {{ $product->currentBatch()?->id ?? 'null' }}, {{ $product->total_stock }})">
                                🔧 Adjust
                            </button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Recent Adjustments --}}
    @if($recentAdjustments->isNotEmpty())
    <div class="glass-card overflow-hidden">
        <div class="px-5 py-4 border-b" style="border-color:var(--border)">
            <h3 class="font-bold text-sm" style="color:var(--text-primary)">🕐 Recent Adjustments</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr><th>Product</th><th>Type</th><th>Before</th><th>Change</th><th>After</th><th>Reason</th><th>By</th><th>Date</th></tr>
                </thead>
                <tbody>
                    @foreach($recentAdjustments as $adj)
                    <tr>
                        <td class="text-sm font-semibold">{{ $adj->product->name }}</td>
                        <td><span class="badge {{ $adj->type==='add' ? 'badge-success' : ($adj->type==='remove' ? 'badge-danger' : 'badge-info') }}">
                            {{ $adj->type==='add' ? '➕' : ($adj->type==='remove' ? '➖' : '🔄') }} {{ ucfirst($adj->type) }}
                        </span></td>
                        <td class="text-sm">{{ $adj->quantity_before }}</td>
                        <td class="font-bold text-sm {{ $adj->quantity_change > 0 ? 'text-emerald-500' : 'text-rose-500' }}">
                            {{ $adj->quantity_change > 0 ? '+' : '' }}{{ $adj->quantity_change }}
                        </td>
                        <td class="text-sm">{{ $adj->quantity_after }}</td>
                        <td class="text-xs max-w-xs truncate" style="color:var(--text-muted)">{{ $adj->reason ?? '—' }}</td>
                        <td class="text-xs">{{ $adj->adjusted_by }}</td>
                        <td class="text-xs" style="color:var(--text-muted)">{{ $adj->created_at->diffForHumans() }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Adjustment Modal --}}
    <div x-show="showModal" class="modal-overlay" x-transition>
        <div class="modal-box max-w-md">
            <div class="modal-header">
                <h2 class="font-bold text-lg" style="color:var(--text-primary)">🔧 Stock Adjustment</h2>
                <button @click="showModal=false" class="text-2xl leading-none hover:opacity-60">✕</button>
            </div>
            <form method="POST" action="{{ route('inventory.adjust') }}">
                @csrf
                <input type="hidden" name="product_id" :value="adjProductId">
                <input type="hidden" name="batch_id" :value="adjBatchId">
                <div class="modal-body space-y-4">
                    <p class="font-semibold" style="color:var(--text-primary)" x-text="'Adjusting: ' + adjProductName"></p>
                    <p class="text-sm" style="color:var(--text-muted)">Current stock: <strong x-text="adjCurrentStock"></strong></p>
                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Adjustment Type</label>
                        <div class="grid grid-cols-3 gap-2">
                            <label class="cursor-pointer">
                                <input type="radio" name="type" value="add" x-model="adjType" class="sr-only">
                                <div :class="adjType==='add'?'ring-2 ring-emerald-500':''" class="p-3 rounded-xl text-center text-sm border hover:opacity-80" style="border-color:var(--border);">➕ Add</div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="type" value="remove" x-model="adjType" class="sr-only">
                                <div :class="adjType==='remove'?'ring-2 ring-rose-500':''" class="p-3 rounded-xl text-center text-sm border hover:opacity-80" style="border-color:var(--border);">➖ Remove</div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="type" value="correction" x-model="adjType" class="sr-only">
                                <div :class="adjType==='correction'?'ring-2 ring-crystal-500':''" class="p-3 rounded-xl text-center text-sm border hover:opacity-80" style="border-color:var(--border);">🔄 Set</div>
                            </label>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)" x-text="adjType==='correction' ? 'New Quantity' : 'Quantity'"></label>
                        <input type="number" name="quantity_change" x-model.number="adjQty" min="0" required class="input-crystal">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Reason</label>
                        <textarea name="reason" rows="2" class="input-crystal" placeholder="Reason for adjustment…"></textarea>
                    </div>
                    <div class="p-3 rounded-xl" style="background:rgb(var(--brand-500) / 0.06);">
                        <p class="text-xs" style="color:var(--text-muted)">
                            New stock: <strong x-text="newStock"></strong>
                        </p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" @click="showModal=false" class="btn-outline">Cancel</button>
                    <button type="submit" class="btn-crystal">✅ Apply Adjustment</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function inventoryPage() {
    return {
        search: '',
        showModal: false,
        adjProductId: null,
        adjBatchId: null,
        adjProductName: '',
        adjCurrentStock: 0,
        adjType: 'add',
        adjQty: 0,
        get newStock() {
            if (this.adjType === 'add') return this.adjCurrentStock + this.adjQty;
            if (this.adjType === 'remove') return Math.max(0, this.adjCurrentStock - this.adjQty);
            return this.adjQty;
        },
        openAdjust(id, name, batchId, stock) {
            this.adjProductId   = id;
            this.adjBatchId     = batchId;
            this.adjProductName = name;
            this.adjCurrentStock = stock;
            this.adjType = 'add';
            this.adjQty  = 0;
            this.showModal = true;
        }
    };
}
</script>
@endpush
