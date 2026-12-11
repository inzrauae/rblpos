@extends('layouts.app')
@section('title', 'Damage Stock')
@section('page_title', 'Damage Stock')
@section('page_subtitle', 'Track damaged inventory from returns and manual entries')

@section('content')
<div x-data="damageManager()" class="space-y-5">

    {{-- ── Stats ── --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="glass-card p-4 flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0" style="background:rgb(var(--danger) / 0.12);">
                <i class="ph ph-arrow-counter-clockwise" style="font-size:22px;color:rgb(var(--danger));"></i>
            </div>
            <div>
                <p class="text-xs" style="color:var(--text-muted)">From Returns</p>
                <p class="font-bold text-xl" style="color:var(--text-primary)">{{ number_format($totalReturnDamage) }}</p>
                <p class="text-[10px]" style="color:var(--text-muted)">units</p>
            </div>
        </div>
        <div class="glass-card p-4 flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0" style="background:rgba(249,115,22,0.12);">
                <i class="ph ph-warning" style="font-size:22px;color:#f97316;"></i>
            </div>
            <div>
                <p class="text-xs" style="color:var(--text-muted)">Manual Damage</p>
                <p class="font-bold text-xl" style="color:var(--text-primary)">{{ number_format($totalManualDamage) }}</p>
                <p class="text-[10px]" style="color:var(--text-muted)">units</p>
            </div>
        </div>
        <div class="glass-card p-4 flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0" style="background:rgb(var(--danger) / 0.12);">
                <i class="ph ph-currency-circle-dollar" style="font-size:22px;color:rgb(var(--danger));"></i>
            </div>
            <div>
                <p class="text-xs" style="color:var(--text-muted)">Return Damage Value</p>
                <p class="font-bold text-lg" style="color:var(--text-primary)">
                    {{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($totalDamageValue, 2) }}
                </p>
            </div>
        </div>
        <div class="glass-card p-4 flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0" style="background:rgb(var(--brand-600) / 0.12);">
                <i class="ph ph-package" style="font-size:22px;color:rgb(var(--brand-600));"></i>
            </div>
            <div>
                <p class="text-xs" style="color:var(--text-muted)">Total Damage</p>
                <p class="font-bold text-xl" style="color:var(--text-primary)">{{ number_format($totalReturnDamage + $totalManualDamage) }}</p>
                <p class="text-[10px]" style="color:var(--text-muted)">units total</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- ── Record New Damage (left form) ── --}}
        <div class="lg:col-span-1">
            <div class="glass-card p-5 space-y-4">
                <h3 class="font-bold text-base flex items-center gap-2" style="color:var(--text-primary)">
                    <i class="ph ph-plus-circle" style="font-size:18px;color:#f97316;"></i>
                    Record New Damage
                </h3>

                @if(session('success'))
                <div class="p-3 rounded-xl text-sm flex items-center gap-2" style="background:rgb(var(--success) / 0.1);color:rgb(var(--success));border:1px solid rgb(var(--success) / 0.2);">
                    <i class="ph ph-check-circle"></i> {{ session('success') }}
                </div>
                @endif

                @if($errors->any())
                <div class="p-3 rounded-xl text-sm" style="background:rgb(var(--danger) / 0.08);color:rgb(var(--danger));border:1px solid rgb(var(--danger) / 0.2);">
                    @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
                </div>
                @endif

                <form method="POST" action="{{ route('damage.store') }}" class="space-y-4"
                      x-data="{ selectedProduct: null, batches: [] }"
                      @submit.prevent="$el.submit()">
                    @csrf

                    {{-- Product selector --}}
                    <div>
                        <label class="text-xs font-semibold mb-1.5 block" style="color:var(--text-muted)">Product *</label>
                        <select name="product_id" class="input-crystal"
                                @change="
                                    selectedProduct = $event.target.value;
                                    batches = {{ $products->map(fn($p) => [
                                        'id' => $p->id,
                                        'batches' => $p->batches->map(fn($b) => [
                                            'id' => $b->id,
                                            'label' => 'Batch #'.$b->id.' — Stock: '.$b->quantity.' @ '.$b->selling_price,
                                            'qty' => $b->quantity,
                                        ])->values()
                                    ])->keyBy('id')->toJson() }}[selectedProduct]?.batches ?? []
                                " required>
                            <option value="">Select product…</option>
                            @foreach($categories as $cat)
                            <optgroup label="{{ $cat->name }}">
                                @foreach($products->where('category_id', $cat->id) as $prod)
                                <option value="{{ $prod->id }}">{{ $prod->name }} ({{ $prod->sku }})</option>
                                @endforeach
                            </optgroup>
                            @endforeach
                        </select>
                    </div>

                    {{-- Batch --}}
                    <div>
                        <label class="text-xs font-semibold mb-1.5 block" style="color:var(--text-muted)">Batch *</label>
                        <select name="batch_id" class="input-crystal" required>
                            <option value="">Select product first…</option>
                            <template x-for="b in batches" :key="b.id">
                                <option :value="b.id" x-text="b.label"></option>
                            </template>
                        </select>
                        <p class="text-[10px] mt-1" style="color:var(--text-muted)">Only batches with available stock are shown.</p>
                    </div>

                    {{-- Quantity --}}
                    <div>
                        <label class="text-xs font-semibold mb-1.5 block" style="color:var(--text-muted)">Damaged Quantity *</label>
                        <input type="number" name="quantity" min="1" required class="input-crystal" placeholder="e.g. 3">
                    </div>

                    {{-- Reason --}}
                    <div>
                        <label class="text-xs font-semibold mb-1.5 block" style="color:var(--text-muted)">Reason / Description *</label>
                        <textarea name="reason" rows="3" required class="input-crystal resize-none"
                                  placeholder="e.g. Broken during warehouse handling, floor drop, water damage…"></textarea>
                    </div>

                    <button type="submit" class="btn-crystal w-full flex items-center justify-center gap-2">
                        <i class="ph ph-warning" style="font-size:16px;"></i>
                        Record Damage
                    </button>
                </form>
            </div>
        </div>

        {{-- ── Damage Records (right table) ── --}}
        <div class="lg:col-span-2 space-y-4">

            {{-- Search + Tabs --}}
            <div class="glass-card p-4 flex flex-wrap gap-3 items-center">
                <form method="GET" action="{{ route('damage.index') }}" class="flex gap-2 flex-1 min-w-48">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <div class="relative flex-1">
                        <i class="ph ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2" style="font-size:15px;color:var(--text-muted);"></i>
                        <input type="text" name="search" value="{{ request('search') }}"
                               placeholder="Search product name…"
                               class="input-crystal pl-9 py-2">
                    </div>
                    <button type="submit" class="btn-crystal btn-sm">Search</button>
                    @if(request('search'))
                    <a href="{{ route('damage.index', ['tab' => $tab]) }}" class="btn-outline btn-sm">Clear</a>
                    @endif
                </form>
            </div>

            {{-- Tab switcher --}}
            <div class="flex gap-1 p-1 rounded-xl w-fit" style="background:rgb(var(--brand-600) / 0.06);border:1px solid rgb(var(--brand-600) / 0.12);">
                <a href="{{ route('damage.index', array_merge(request()->except('tab','rpage','mpage'), ['tab'=>'returns'])) }}"
                   class="px-4 py-1.5 rounded-lg text-sm font-semibold transition-all
                          {{ $tab==='returns' ? 'btn-crystal' : 'text-crystal-600 hover:bg-white/20' }}">
                    <i class="ph ph-arrow-counter-clockwise" style="font-size:14px;"></i>
                    From Returns
                    <span class="ml-1.5 text-xs px-1.5 py-0.5 rounded-full"
                          style="background:rgb(var(--danger) / 0.12);color:rgb(var(--danger));">{{ $totalReturnDamage }}</span>
                </a>
                <a href="{{ route('damage.index', array_merge(request()->except('tab','rpage','mpage'), ['tab'=>'manual'])) }}"
                   class="px-4 py-1.5 rounded-lg text-sm font-semibold transition-all
                          {{ $tab==='manual' ? 'btn-crystal' : 'text-crystal-600 hover:bg-white/20' }}">
                    <i class="ph ph-warning" style="font-size:14px;"></i>
                    Manual Records
                    <span class="ml-1.5 text-xs px-1.5 py-0.5 rounded-full"
                          style="background:rgba(249,115,22,0.12);color:#f97316;">{{ $totalManualDamage }}</span>
                </a>
            </div>

            {{-- FROM RETURNS TAB --}}
            @if($tab === 'returns')
            <div class="glass-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Return #</th>
                                <th class="text-center">Qty</th>
                                <th>Condition</th>
                                <th>Reason</th>
                                <th>Value</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($returnDamaged as $item)
                            <tr>
                                <td>
                                    <p class="font-semibold text-sm" style="color:var(--text-primary)">{{ $item->product_name }}</p>
                                </td>
                                <td>
                                    <a href="{{ route('returns.show', $item->return_order_id) }}"
                                       class="font-mono text-xs text-crystal-600 hover:underline">
                                        {{ $item->returnOrder?->return_number ?? '—' }}
                                    </a>
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-danger">{{ $item->quantity }}</span>
                                </td>
                                <td>
                                    <span class="badge {{ $item->condition === 'damaged' ? 'badge-danger' : 'badge-warning' }}">
                                        {{ ucfirst($item->condition) }}
                                    </span>
                                </td>
                                <td class="text-xs max-w-xs truncate" style="color:var(--text-muted)">
                                    {{ $item->reason ?: '—' }}
                                </td>
                                <td class="font-semibold text-rose-500">
                                    {{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($item->quantity * $item->unit_price, 2) }}
                                </td>
                                <td class="text-xs" style="color:var(--text-muted)">
                                    {{ $item->created_at->format('d M Y') }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-8" style="color:var(--text-muted)">
                                    <i class="ph ph-check-circle" style="font-size:32px;opacity:0.3;"></i>
                                    <p class="mt-2 text-sm">No damaged items from returns</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($returnDamaged->hasPages())
                <div class="p-4 border-t" style="border-color:var(--border)">
                    {{ $returnDamaged->links() }}
                </div>
                @endif
            </div>

            {{-- MANUAL DAMAGE TAB --}}
            @else
            <div class="glass-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th class="text-center">Qty</th>
                                <th class="text-center">Stock Before</th>
                                <th class="text-center">Stock After</th>
                                <th>Reason</th>
                                <th>Recorded By</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($manualDamage as $adj)
                            <tr>
                                <td>
                                    <p class="font-semibold text-sm" style="color:var(--text-primary)">{{ $adj->product?->name ?? '—' }}</p>
                                    <p class="font-mono text-[10px]" style="color:var(--text-muted)">{{ $adj->product?->sku }}</p>
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-danger">{{ abs($adj->quantity_change) }}</span>
                                </td>
                                <td class="text-center text-sm font-mono" style="color:var(--text-muted)">
                                    {{ $adj->quantity_before }}
                                </td>
                                <td class="text-center text-sm font-mono font-semibold" style="color:var(--text-primary)">
                                    {{ $adj->quantity_after }}
                                </td>
                                <td class="text-xs max-w-xs truncate" style="color:var(--text-muted)">
                                    {{ $adj->reason }}
                                </td>
                                <td class="text-xs" style="color:var(--text-muted)">
                                    {{ $adj->adjusted_by ?? '—' }}
                                </td>
                                <td class="text-xs" style="color:var(--text-muted)">
                                    {{ $adj->created_at->format('d M Y H:i') }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-8" style="color:var(--text-muted)">
                                    <i class="ph ph-warning" style="font-size:32px;opacity:0.3;"></i>
                                    <p class="mt-2 text-sm">No manual damage records yet</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($manualDamage->hasPages())
                <div class="p-4 border-t" style="border-color:var(--border)">
                    {{ $manualDamage->links() }}
                </div>
                @endif
            </div>
            @endif

        </div>{{-- /right col --}}
    </div>
</div>
@endsection

@push('scripts')
<script>
function damageManager() {
    return {};
}
</script>
@endpush
