@extends('layouts.app')
@section('title', 'Return '.$return->return_number)
@section('page_title','🔄 Return Detail')
@section('page_subtitle', $return->return_number)

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
    <div class="lg:col-span-2 space-y-4">
        <div class="glass-card p-5 space-y-3">
            <h3 class="font-bold text-sm" style="color:var(--text-primary)">📋 Return Info</h3>
            <div class="grid grid-cols-2 gap-3 text-sm">
                <div><span style="color:var(--text-muted)">Return #:</span> <span class="font-mono font-bold text-amber-600">{{ $return->return_number }}</span></div>
                <div><span style="color:var(--text-muted)">Original Order:</span> <a href="{{ route('orders.show', $return->order_id) }}" class="text-crystal-600 hover:underline font-mono">{{ $return->order_number }}</a></div>
                <div><span style="color:var(--text-muted)">Customer:</span> {{ $return->customer?->name ?? 'Walk-in' }}</div>
                <div><span style="color:var(--text-muted)">Date:</span> {{ $return->created_at->format('d M Y H:i') }}</div>
                <div><span style="color:var(--text-muted)">Reason:</span> {{ $return->reason }}</div>
                <div><span style="color:var(--text-muted)">By:</span> {{ $return->processed_by ?? '—' }}</div>
            </div>
            @if($return->notes)
            <div class="p-3 rounded-xl text-sm" style="background:rgb(var(--brand-500) / 0.05);">📝 {{ $return->notes }}</div>
            @endif
        </div>

        <div class="glass-card overflow-hidden">
            <div class="px-5 py-4 border-b" style="border-color:var(--border)"><h3 class="font-bold text-sm" style="color:var(--text-primary)">📦 Returned Items</h3></div>
            <table class="data-table">
                <thead><tr><th>Product</th><th>Qty</th><th>Unit Price</th><th>Condition</th><th>Disposition</th><th>Refund</th></tr></thead>
                <tbody>
                    @foreach($return->items as $item)
                    <tr>
                        <td class="font-semibold text-sm">{{ $item->product_name }}</td>
                        <td class="text-center">{{ $item->quantity }}</td>
                        <td>{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($item->unit_price, 2) }}</td>
                        <td>
                            <span class="badge {{ $item->condition==='good' ? 'badge-success' : 'badge-danger' }}">
                                {{ $item->condition==='good' ? '✅' : ($item->condition==='damaged' ? '💥' : '⚠️') }} {{ ucfirst($item->condition) }}
                            </span>
                        </td>
                        <td>
                            <span class="text-sm" x-data>{{ $item->disposition_icon }} {{ ucfirst(str_replace('_',' ',$item->disposition)) }}</span>
                        </td>
                        <td class="font-bold text-rose-600">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($item->refund_amount, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="space-y-4">
        <div class="glass-card p-5 space-y-2">
            <h3 class="font-bold text-sm mb-3" style="color:var(--text-primary)">💰 Refund Summary</h3>
            <div class="flex justify-between text-sm"><span style="color:var(--text-muted)">Subtotal</span><span>{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($return->subtotal, 2) }}</span></div>
            <div class="flex justify-between font-bold text-base border-t pt-2" style="border-color:var(--border);">
                <span style="color:var(--text-primary)">Refunded</span>
                <span class="text-rose-600">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($return->refund_amount, 2) }}</span>
            </div>
        </div>
        <div class="glass-card p-5">
            <h3 class="font-bold text-sm mb-3" style="color:var(--text-primary)">💳 Refund Payments</h3>
            @foreach($return->payments as $pmt)
            <div class="flex justify-between items-center p-2.5 rounded-xl mb-2" style="background:rgb(var(--danger) / 0.05);border:1px solid rgb(var(--danger) / 0.2);">
                <span class="text-sm capitalize">{{ str_replace('_',' ',$pmt->method) }}</span>
                <span class="font-bold text-rose-600">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($pmt->amount, 2) }}</span>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
