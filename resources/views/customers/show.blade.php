@extends('layouts.app')
@section('title', $customer->name)
@section('page_title', $customer->tier_icon.' '.$customer->name)
@section('page_subtitle', 'Customer Profile')

@section('header_actions')
<a href="{{ route('customers.edit', $customer) }}" class="btn-outline">✏️ Edit</a>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

    {{-- Profile Card --}}
    <div class="space-y-4">
        <div class="glass-card p-5 text-center space-y-3">
            <div class="w-20 h-20 mx-auto rounded-full flex items-center justify-center text-4xl"
                 style="background:rgb(var(--brand-500) / 0.12);">{{ $customer->tier_icon }}</div>
            <div>
                <h2 class="font-bold text-lg" style="color:var(--text-primary)">{{ $customer->name }}</h2>
                <p class="text-sm font-mono" style="color:var(--text-muted)">{{ $customer->code }}</p>
            </div>
            <span class="{{ $customer->tier_badge_class }} text-sm px-4 py-1">{{ ucfirst($customer->tier) }} Member</span>
        </div>

        <div class="glass-card p-5 space-y-3">
            <h3 class="font-bold text-sm" style="color:var(--text-primary)">📞 Contact</h3>
            @foreach([['📱',$customer->phone,'Phone'],['📧',$customer->email,'Email'],['🏙️',$customer->city,'City'],['🌍',$customer->country,'Country']] as [$icon,$val,$label])
            @if($val)
            <div class="flex items-center gap-2 text-sm"><span>{{ $icon }}</span><div><p class="text-xs" style="color:var(--text-muted)">{{ $label }}</p><p style="color:var(--text-primary)">{{ $val }}</p></div></div>
            @endif
            @endforeach
        </div>

        <div class="glass-card p-5 space-y-3">
            <h3 class="font-bold text-sm" style="color:var(--text-primary)">📊 Stats</h3>
            <div class="grid grid-cols-2 gap-3">
                <div class="text-center p-3 rounded-xl" style="background:rgb(var(--brand-500) / 0.06);">
                    <p class="text-xl font-bold text-crystal-600">{{ number_format($customer->loyalty_points) }}</p>
                    <p class="text-xs" style="color:var(--text-muted)">Loyalty Points</p>
                </div>
                <div class="text-center p-3 rounded-xl" style="background:rgb(var(--success) / 0.06);">
                    <p class="text-xl font-bold text-emerald-600">{{ $customer->total_orders }}</p>
                    <p class="text-xs" style="color:var(--text-muted)">Total Orders</p>
                </div>
                <div class="col-span-2 text-center p-3 rounded-xl" style="background:rgb(var(--info) / 0.06);">
                    <p class="text-xl font-bold text-cyan-600">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($customer->total_spent, 2) }}</p>
                    <p class="text-xs" style="color:var(--text-muted)">Total Spent</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Order History --}}
    <div class="lg:col-span-2">
        <div class="glass-card overflow-hidden">
            <div class="px-5 py-4 border-b" style="border-color:var(--border)"><h3 class="font-bold text-sm" style="color:var(--text-primary)">🕐 Order History</h3></div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead><tr><th>Order #</th><th>Items</th><th>Total</th><th>Status</th><th>Date</th><th></th></tr></thead>
                    <tbody>
                        @forelse($orders as $order)
                        <tr>
                            <td class="font-mono font-bold text-xs">{{ $order->order_number }}</td>
                            <td class="text-center">{{ $order->items->count() }}</td>
                            <td class="font-bold text-crystal-600">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($order->total, 2) }}</td>
                            <td>{!! $order->status_badge !!}</td>
                            <td class="text-xs" style="color:var(--text-muted)">{{ $order->created_at->format('d M Y H:i') }}</td>
                            <td><a href="{{ route('orders.show', $order) }}" class="btn-crystal btn-sm">👁</a></td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center py-8" style="color:var(--text-muted)">No orders yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4">{{ $orders->links() }}</div>
        </div>
    </div>
</div>
@endsection
