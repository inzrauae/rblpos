@extends('layouts.app')
@section('title','Returns')
@section('page_title','🔄 Returns')
@section('page_subtitle','Return & refund history')

@section('header_actions')
<a href="{{ route('returns.create') }}" class="btn-crystal">➕ New Return</a>
@endsection

@section('content')
<div class="space-y-4">
    <div class="glass-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr><th>Return #</th><th>Original Order</th><th>Customer</th><th>Items</th><th>Refund</th><th>Reason</th><th>Date</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse($returns as $ret)
                    <tr>
                        <td class="font-mono font-bold text-xs text-amber-600">{{ $ret->return_number }}</td>
                        <td><a href="{{ route('orders.show', $ret->order_id) }}" class="text-crystal-600 hover:underline text-xs font-mono">{{ $ret->order_number }}</a></td>
                        <td class="text-sm">{{ $ret->customer?->name ?? 'Walk-in' }}</td>
                        <td class="text-center">{{ $ret->items->count() }}</td>
                        <td class="font-bold text-rose-600">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($ret->refund_amount, 2) }}</td>
                        <td class="text-xs max-w-xs truncate" style="color:var(--text-muted)">{{ $ret->reason }}</td>
                        <td class="text-xs" style="color:var(--text-muted)">{{ $ret->created_at->format('d M Y H:i') }}</td>
                        <td><a href="{{ route('returns.show', $ret) }}" class="btn-crystal btn-sm">👁 View</a></td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center py-10" style="color:var(--text-muted)"><span class="text-4xl block mb-2">📭</span>No returns yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $returns->links() }}</div>
    </div>
</div>
@endsection
