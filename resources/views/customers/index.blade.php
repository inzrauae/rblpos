@extends('layouts.app')
@section('title','Customers')
@section('page_title','👥 Customers')
@section('page_subtitle','Loyalty tiers & customer profiles')

@section('header_actions')
<a href="{{ route('customers.create') }}" class="btn-crystal">➕ Add Customer</a>
@endsection

@section('content')
<div class="space-y-4">
    <div class="glass-card p-4 flex flex-wrap gap-3 items-center">
        <form method="GET" class="flex flex-wrap gap-3 flex-1">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="🔍 Name, phone, email…" class="input-crystal flex-1 min-w-40 py-2">
            <select name="tier" class="input-crystal py-2 w-36">
                <option value="">All Tiers</option>
                @foreach(['bronze','silver','gold','platinum'] as $t)
                <option value="{{ $t }}" @selected(request('tier')===$t)>{{ ucfirst($t) }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-crystal">🔍 Filter</button>
            <a href="{{ route('customers.index') }}" class="btn-outline">✕</a>
        </form>
    </div>

    <div class="glass-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr><th>Customer</th><th>Contact</th><th>Tier</th><th>Points</th><th>Total Spent</th><th>Orders</th><th>Since</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                    <tr>
                        <td>
                            <div class="flex items-center gap-2">
                                <span class="text-xl">{{ $customer->tier_icon }}</span>
                                <div>
                                    <p class="font-semibold text-sm">{{ $customer->name }}</p>
                                    <p class="text-xs font-mono" style="color:var(--text-muted)">{{ $customer->code }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="text-xs">
                            <p>{{ $customer->phone ?? '—' }}</p>
                            <p style="color:var(--text-muted)">{{ $customer->email ?? '' }}</p>
                        </td>
                        <td><span class="{{ $customer->tier_badge_class }}">{{ ucfirst($customer->tier) }}</span></td>
                        <td class="font-bold text-crystal-600">{{ number_format($customer->loyalty_points) }} <span class="text-xs font-normal" style="color:var(--text-muted)">pts</span></td>
                        <td class="font-bold">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($customer->total_spent, 2) }}</td>
                        <td class="text-center">{{ number_format($customer->total_orders) }}</td>
                        <td class="text-xs" style="color:var(--text-muted)">{{ $customer->created_at->format('M Y') }}</td>
                        <td><a href="{{ route('customers.show', $customer) }}" class="btn-crystal btn-sm">👁 View</a></td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center py-10" style="color:var(--text-muted)"><span class="text-4xl block mb-2">👥</span>No customers yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $customers->links() }}</div>
    </div>
</div>
@endsection
