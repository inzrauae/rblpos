@extends('layouts.app')
@section('title', $product->name)
@section('page_title', ($product->is_service ? '🛠️ ' : '📦 ').$product->name)
@section('page_subtitle', 'SKU: '.$product->sku)

@section('header_actions')
<a href="{{ route('products.edit', $product) }}" class="btn-outline">✏️ Edit</a>
@endsection

@section('content')
<div class="space-y-4" x-data="{ showBatchForm: false }">

    {{-- Product Info --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="glass-card p-5 space-y-3">
            <div class="w-full h-28 rounded-xl flex items-center justify-center text-6xl"
                 style="background:rgb(var(--brand-500) / 0.08);">{{ $product->is_service ? '🛠️' : '📦' }}</div>
            <div>
                <h2 class="font-bold text-lg" style="color:var(--text-primary)">{{ $product->name }}</h2>
                <p class="text-sm" style="color:var(--text-muted)">{{ $product->sku }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if($product->is_service)<span class="badge badge-info">Service</span>@endif
                <span class="badge badge-crystal">{{ $product->category->icon }} {{ $product->category->name }}</span>
                @if($product->is_active)
                    <span class="badge badge-success">✅ Active</span>
                @else
                    <span class="badge badge-gray">⏸ Inactive</span>
                @endif
            </div>
            @if($product->description)
            <p class="text-xs" style="color:var(--text-muted)">{{ $product->description }}</p>
            @endif
        </div>

        @if($product->is_service)
        <div class="glass-card p-5 space-y-4 md:col-span-2">
            <h3 class="font-bold text-sm" style="color:var(--text-primary)">🛠️ Service</h3>
            <div class="grid grid-cols-2 gap-3">
                <div class="text-center p-3 rounded-xl" style="background:rgb(var(--success) / 0.08);">
                    <p class="text-2xl font-bold text-emerald-600">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($product->current_price, 2) }}</p>
                    <p class="text-xs" style="color:var(--text-muted)">Price per {{ $product->unit }}</p>
                </div>
                <div class="text-center p-3 rounded-xl" style="background:rgb(var(--brand-500) / 0.08);">
                    <p class="text-2xl font-bold text-crystal-600 dark:text-crystal-400">{{ number_format(\App\Models\OrderItem::where('product_id', $product->id)->sum('quantity')) }}</p>
                    <p class="text-xs" style="color:var(--text-muted)">Times sold</p>
                </div>
            </div>
            <p class="text-xs" style="color:var(--text-muted)">Services have no stock — they can always be sold from the POS.</p>
        </div>
        @else
        <div class="glass-card p-5 space-y-4 md:col-span-2">
            <h3 class="font-bold text-sm" style="color:var(--text-primary)">📊 Stock Summary</h3>
            <div class="grid grid-cols-3 gap-3">
                <div class="text-center p-3 rounded-xl" style="background:rgb(var(--brand-500) / 0.08);">
                    <p class="text-2xl font-bold text-crystal-600 dark:text-crystal-400">{{ $product->total_stock }}</p>
                    <p class="text-xs" style="color:var(--text-muted)">Total Stock</p>
                </div>
                <div class="text-center p-3 rounded-xl" style="background:rgb(var(--success) / 0.08);">
                    <p class="text-2xl font-bold text-emerald-600">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($product->current_price, 2) }}</p>
                    <p class="text-xs" style="color:var(--text-muted)">Current Price</p>
                </div>
                <div class="text-center p-3 rounded-xl" style="background:rgb(var(--info) / 0.08);">
                    <p class="text-2xl font-bold text-cyan-600">{{ $product->batches->count() }}</p>
                    <p class="text-xs" style="color:var(--text-muted)">Batches</p>
                </div>
            </div>
            <div class="text-xs" style="color:var(--text-muted)">
                Unit: <strong>{{ $product->unit }}</strong> &nbsp;|&nbsp;
                Low stock alert at: <strong>{{ $product->low_stock_threshold }}</strong>
            </div>
        </div>
        @endif
    </div>

    @unless($product->is_service)
    {{-- Batches --}}
    <div class="glass-card overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b" style="border-color:var(--border)">
            <h3 class="font-bold text-sm" style="color:var(--text-primary)">📦 Batch History</h3>
            <button @click="showBatchForm=!showBatchForm" class="btn-crystal btn-sm">➕ Add Batch</button>
        </div>

        {{-- Add Batch Form --}}
        <div x-show="showBatchForm" x-transition class="p-5 border-b" style="border-color:var(--border);background:rgb(var(--brand-500) / 0.03);">
            <form method="POST" action="{{ route('products.add-batch', $product) }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1" style="color:var(--text-muted)">Batch Number</label>
                        <input type="text" name="batch_number" required class="input-crystal py-2"
                               value="BATCH-{{ str_pad($product->batches->count()+1, 3, '0', STR_PAD_LEFT) }}">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1" style="color:var(--text-muted)">Purchase Date</label>
                        <input type="date" name="purchase_date" value="{{ now()->toDateString() }}" required class="input-crystal py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1" style="color:var(--text-muted)">Cost Price</label>
                        <input type="number" name="cost_price" step="0.01" min="0" required class="input-crystal py-2" placeholder="0.00">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1" style="color:var(--text-muted)">Selling Price</label>
                        <input type="number" name="selling_price" step="0.01" min="0" required class="input-crystal py-2" placeholder="0.00">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1" style="color:var(--text-muted)">Quantity</label>
                        <input type="number" name="quantity" min="1" required class="input-crystal py-2" placeholder="0">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1" style="color:var(--text-muted)">Supplier</label>
                        <input type="text" name="supplier" class="input-crystal py-2" placeholder="Supplier">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1" style="color:var(--text-muted)">Expiry Date</label>
                        <input type="date" name="expiry_date" class="input-crystal py-2">
                    </div>
                    <div class="flex items-end">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="set_as_current" value="1" checked class="w-4 h-4 accent-crystal-600">
                            <span class="text-xs" style="color:var(--text-muted)">Set as current</span>
                        </label>
                    </div>
                </div>
                <textarea name="notes" rows="2" class="input-crystal text-sm" placeholder="Batch notes (optional)…"></textarea>
                <div class="flex gap-2">
                    <button type="submit" class="btn-crystal btn-sm">✅ Add Batch</button>
                    <button type="button" @click="showBatchForm=false" class="btn-outline btn-sm">Cancel</button>
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Batch #</th>
                        <th>Purchase Date</th>
                        <th>Cost</th>
                        <th>Sell Price</th>
                        <th>Margin</th>
                        <th>Stock</th>
                        <th>Supplier</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($product->batches as $batch)
                    <tr>
                        <td class="font-mono font-bold text-xs">{{ $batch->batch_number }}</td>
                        <td class="text-xs">{{ $batch->purchase_date->format('d M Y') }}</td>
                        <td class="text-xs">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($batch->cost_price, 2) }}</td>
                        <td class="font-bold text-crystal-600 dark:text-crystal-400">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($batch->selling_price, 2) }}</td>
                        <td>
                            <span class="badge badge-success">{{ $batch->margin_percent }}%</span>
                        </td>
                        <td>
                            <span class="font-bold">{{ $batch->quantity }}</span>
                            <span class="text-xs" style="color:var(--text-muted)">/ {{ $batch->original_quantity }}</span>
                        </td>
                        <td class="text-xs">{{ $batch->supplier ?? '—' }}</td>
                        <td>
                            @if($batch->is_current && $batch->quantity > 0)
                                <span class="badge badge-success">✅ Active</span>
                            @elseif($batch->quantity <= 0)
                                <span class="badge badge-danger">❌ Empty</span>
                            @else
                                <span class="badge badge-gray">Inactive</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endunless
</div>
@endsection
