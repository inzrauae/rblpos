@extends('layouts.app')
@section('title','Orders')
@section('page_title','📋 Orders')
@section('page_subtitle','Order history & receipts')

@section('content')
<div class="space-y-4">
    <div class="glass-card p-4 flex flex-wrap gap-3 items-center">
        <form method="GET" class="flex flex-wrap gap-3 flex-1">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="🔍 Search order # or customer…" class="input-crystal flex-1 min-w-40 py-2">
            <input type="date" name="from" value="{{ request('from') }}" class="input-crystal py-2 w-36">
            <input type="date" name="to" value="{{ request('to') }}" class="input-crystal py-2 w-36">
            <select name="status" class="input-crystal py-2 w-36">
                <option value="">All Status</option>
                @foreach(['pending','completed','partial_refund','refunded','void'] as $s)
                <option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst(str_replace('_',' ',$s)) }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-crystal">🔍 Filter</button>
            <a href="{{ route('orders.index') }}" class="btn-outline">✕</a>
        </form>
    </div>

    <div class="glass-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr><th>Order #</th><th>Customer</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                    <tr>
                        <td class="font-mono font-bold text-xs">{{ $order->order_number }}</td>
                        <td class="text-sm">{{ $order->customer_name ?? 'Walk-in' }}</td>
                        <td class="text-center">{{ $order->items->count() }}</td>
                        <td class="font-bold text-crystal-600 dark:text-crystal-400">
                            {{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($order->total, 2) }}
                        </td>
                        <td>
                            <div class="flex flex-wrap gap-1">
                                @foreach($order->payments as $pmt)
                                <span class="badge badge-info text-[10px]">{{ $pmt->method_icon }} {{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($pmt->amount, 2) }}</span>
                                @endforeach
                            </div>
                        </td>
                        <td>{!! $order->status_badge !!}</td>
                        <td class="text-xs" style="color:var(--text-muted)">{{ $order->created_at->format('d M Y H:i') }}</td>
                        <td class="whitespace-nowrap">
                            <a href="{{ route('orders.show', $order) }}" class="btn-crystal btn-sm">👁 View</a>
                            <a href="{{ route('orders.invoice', $order) }}" target="_blank" class="btn-outline btn-sm">📄 Invoice</a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center py-10" style="color:var(--text-muted)"><span class="text-4xl block mb-2">📭</span>No orders found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $orders->links() }}</div>
    </div>
</div>
@endsection
