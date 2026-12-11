@extends('layouts.app')
@section('title','Promotions')
@section('page_title','🎁 Promotions')
@section('page_subtitle','Discounts, deals & loyalty offers')

@section('header_actions')
<a href="{{ route('promotions.create') }}" class="btn-crystal">➕ New Promotion</a>
@endsection

@section('content')
<div class="space-y-4">
    <div class="glass-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr><th>Name</th><th>Type</th><th>Code</th><th>Value</th><th>Usage</th><th>Validity</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    @forelse($promotions as $promo)
                    <tr>
                        <td>
                            <div>
                                <p class="font-semibold text-sm">{{ $promo->type_icon }} {{ $promo->name }}</p>
                            </div>
                        </td>
                        <td><span class="badge badge-crystal">{{ $promo->type_label }}</span></td>
                        <td class="font-mono text-xs">{{ $promo->code ?? '—' }}</td>
                        <td class="font-bold text-sm">
                            @if($promo->type === 'percentage')
                                {{ $promo->value }}%
                            @elseif($promo->type === 'fixed_amount')
                                {{ $settings['currency_symbol'] ?? 'Rs.' }}{{ $promo->value }}
                            @elseif($promo->type === 'buy_x_get_y')
                                Buy {{ $promo->buy_quantity }} Get {{ $promo->get_quantity }}
                            @else
                                {{ $promo->value ?? '—' }}
                            @endif
                        </td>
                        <td class="text-sm">
                            {{ $promo->usage_count }}
                            @if($promo->max_usage) / {{ $promo->max_usage }} @endif
                        </td>
                        <td class="text-xs" style="color:var(--text-muted)">
                            @if($promo->start_date || $promo->end_date)
                                {{ $promo->start_date?->format('d M') ?? '∞' }} → {{ $promo->end_date?->format('d M Y') ?? '∞' }}
                            @else
                                Always
                            @endif
                        </td>
                        <td>
                            @if($promo->is_active_now)
                                <span class="badge badge-success">✅ Active</span>
                            @elseif(!$promo->is_active)
                                <span class="badge badge-gray">⏸ Paused</span>
                            @else
                                <span class="badge badge-warning">⏰ Scheduled</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex gap-1.5">
                                <a href="{{ route('promotions.edit', $promo) }}" class="btn-outline btn-sm">✏️</a>
                                <form method="POST" action="{{ route('promotions.toggle', $promo) }}" class="inline">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="{{ $promo->is_active ? 'btn-warning' : 'btn-success' }} btn-sm">
                                        {{ $promo->is_active ? '⏸' : '▶️' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center py-10" style="color:var(--text-muted)"><span class="text-4xl block mb-2">🎁</span>No promotions yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $promotions->links() }}</div>
    </div>
</div>
@endsection
