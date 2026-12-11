@extends('layouts.app')
@php $listType = in_array(request('type'), ['product','service']) ? request('type') : null; @endphp
@section('title', $listType === 'service' ? 'Services' : ($listType === 'product' ? 'Products' : 'Products & Services'))
@section('page_title', $listType === 'service' ? '🛠️ Services' : ($listType === 'product' ? '📦 Products' : '📦 Products & Services'))
@section('page_subtitle', $listType === 'service' ? 'Services you sell at a fixed price (no stock)' : 'Manage catalogue & batch pricing')

@section('header_actions')
<a href="{{ route('products.create', ['type' => 'product']) }}" class="{{ $listType === 'service' ? 'btn-outline' : 'btn-crystal' }}">➕ Add Product</a>
<a href="{{ route('products.create', ['type' => 'service']) }}" class="{{ $listType === 'service' ? 'btn-crystal' : 'btn-outline' }}">➕ Add Service</a>
@endsection

@section('content')
<div class="space-y-4">

    {{-- Filters --}}
    <div class="glass-card p-4 flex flex-wrap gap-3 items-center">
        <form method="GET" class="flex flex-wrap gap-3 flex-1">
            @if($listType)<input type="hidden" name="type" value="{{ $listType }}">@endif
            <input type="text" name="search" value="{{ request('search') }}" placeholder="🔍 Search name or SKU…" class="input-crystal flex-1 min-w-40 py-2">
            <select name="category_id" class="input-crystal py-2 w-44">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                <option value="{{ $cat->id }}" @selected(request('category_id')==$cat->id)>{{ $cat->icon }} {{ $cat->name }}</option>
                @endforeach
            </select>
            <select name="status" class="input-crystal py-2 w-36">
                <option value="">All Status</option>
                <option value="active" @selected(request('status')==='active')>Active</option>
                <option value="inactive" @selected(request('status')==='inactive')>Inactive</option>
            </select>
            <button type="submit" class="btn-crystal">🔍 Filter</button>
            <a href="{{ route('products.index', $listType ? ['type' => $listType] : []) }}" class="btn-outline">✕ Clear</a>
        </form>
    </div>

    {{-- Table --}}
    <div class="glass-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Current Price</th>
                        <th>Stock</th>
                        <th>Batches</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                    <tr>
                        <td>
                            <div>
                                <p class="font-semibold text-sm">{{ $product->name }}
                                    @if($product->is_service)<span class="badge badge-info ml-1">Service</span>@endif
                                </p>
                                <p class="text-xs" style="color:var(--text-muted)">SKU: {{ $product->sku }}</p>
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-crystal">{{ $product->category->icon }} {{ $product->category->name }}</span>
                        </td>
                        <td>
                            <span class="font-bold text-crystal-600 dark:text-crystal-400">
                                {{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($product->current_price, 2) }}
                            </span>
                        </td>
                        <td>
                            <div class="flex items-center gap-2">
                                @if($product->is_service)
                                    <span style="color:var(--text-muted)">— no stock</span>
                                @else
                                <span class="font-bold">{{ $product->total_stock }}</span>
                                @endif
                                @if($product->is_service)
                                @elseif($product->is_out_of_stock)
                                    <span class="badge badge-danger">❌ Out</span>
                                @elseif($product->is_low_stock)
                                    <span class="badge badge-warning">⚠️ Low</span>
                                @else
                                    <span class="badge badge-success">✅ OK</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            @if($product->is_service)<span style="color:var(--text-muted)">—</span>@else<span class="badge badge-info">{{ $product->batches->count() }} batches</span>@endif
                        </td>
                        <td>
                            @if($product->is_active)
                                <span class="badge badge-success">✅ Active</span>
                            @else
                                <span class="badge badge-gray">⏸ Inactive</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex gap-1.5">
                                <a href="{{ route('products.show', $product) }}" class="btn-crystal btn-sm">👁 View</a>
                                <a href="{{ route('products.edit', $product) }}" class="btn-outline btn-sm">✏️ Edit</a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-10" style="color:var(--text-muted)">
                            <span class="text-4xl block mb-2">📭</span>
                            Nothing found. <a href="{{ route('products.create', ['type' => $listType ?? 'product']) }}" class="text-crystal-600 underline">Add your first {{ $listType ?? 'product' }}</a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $products->links() }}</div>
    </div>
</div>
@endsection
