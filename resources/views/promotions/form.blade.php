@extends('layouts.app')
@section('title', isset($promotion) ? 'Edit Promotion' : 'New Promotion')
@section('page_title', isset($promotion) ? '✏️ Edit Promotion' : '🎁 New Promotion')

@section('content')
<div class="max-w-2xl mx-auto">
    <form method="POST"
          action="{{ isset($promotion) ? route('promotions.update', $promotion) : route('promotions.store') }}"
          x-data="promoForm('{{ old('type', $promotion->type ?? 'percentage') }}')"
          class="space-y-4">
        @csrf
        @if(isset($promotion)) @method('PUT') @endif

        <div class="glass-card p-6 space-y-4">
            <h3 class="font-bold text-base" style="color:var(--text-primary)">📋 Basic Details</h3>
            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Promotion Name *</label>
                    <input type="text" name="name" value="{{ old('name', $promotion->name ?? '') }}" required class="input-crystal">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Promo Code (optional)</label>
                    <input type="text" name="code" value="{{ old('code', $promotion->code ?? '') }}" class="input-crystal" placeholder="e.g. SAVE20">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Type *</label>
                    <select name="type" x-model="promoType" required class="input-crystal">
                        <option value="percentage">% Percentage Discount</option>
                        <option value="fixed_amount">$ Fixed Amount Off</option>
                        <option value="buy_x_get_y">🎁 Buy X Get Y</option>
                        <option value="min_purchase">💰 Min Purchase Discount</option>
                        <option value="category_discount">📂 Category Discount</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="glass-card p-6 space-y-4">
            <h3 class="font-bold text-base" style="color:var(--text-primary)">⚙️ Discount Settings</h3>
            <div class="grid grid-cols-2 gap-4">
                <div x-show="['percentage','fixed_amount','min_purchase','category_discount'].includes(promoType)">
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">
                        <span x-text="promoType==='percentage'||promoType==='category_discount' ? 'Discount %' : 'Discount Amount'"></span> *
                    </label>
                    <input type="number" name="value" value="{{ old('value', $promotion->value ?? '') }}" step="0.01" min="0" class="input-crystal">
                </div>
                <div x-show="promoType==='min_purchase'">
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Minimum Purchase</label>
                    <input type="number" name="min_purchase_amount" value="{{ old('min_purchase_amount', $promotion->min_purchase_amount ?? '') }}" step="0.01" min="0" class="input-crystal">
                </div>
                <div x-show="promoType==='buy_x_get_y'" class="col-span-2 grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Buy Quantity *</label>
                        <input type="number" name="buy_quantity" value="{{ old('buy_quantity', $promotion->buy_quantity ?? '') }}" min="1" class="input-crystal">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Get Quantity *</label>
                        <input type="number" name="get_quantity" value="{{ old('get_quantity', $promotion->get_quantity ?? '') }}" min="1" class="input-crystal">
                    </div>
                </div>
            </div>
        </div>

        <div class="glass-card p-6 space-y-4">
            <h3 class="font-bold text-base" style="color:var(--text-primary)">📅 Schedule & Limits</h3>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Start Date</label>
                    <input type="date" name="start_date" value="{{ old('start_date', $promotion->start_date?->toDateString() ?? '') }}" class="input-crystal">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">End Date</label>
                    <input type="date" name="end_date" value="{{ old('end_date', $promotion->end_date?->toDateString() ?? '') }}" class="input-crystal">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Max Usage (blank = unlimited)</label>
                    <input type="number" name="max_usage" value="{{ old('max_usage', $promotion->max_usage ?? '') }}" min="1" class="input-crystal">
                </div>
                <div class="flex items-center gap-3 pt-5">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $promotion->is_active ?? true)) class="w-4 h-4 accent-crystal-600">
                        <span class="text-sm" style="color:var(--text-primary)">Active</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="btn-crystal">✅ {{ isset($promotion) ? 'Save Changes' : 'Create Promotion' }}</button>
            <a href="{{ route('promotions.index') }}" class="btn-outline">Cancel</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function promoForm(initialType) {
    return { promoType: initialType };
}
</script>
@endpush
