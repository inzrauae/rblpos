@extends('layouts.app')
@section('title','Purchase Returns')
@section('page_title','↩ Purchase Returns')
@section('page_subtitle','Supplier / Vendor returns & debit notes')

@section('header_actions')
<a href="{{ route('purchase-returns.create') }}" class="btn-crystal">➕ New Return</a>
@endsection

@section('content')
<div class="space-y-4">
    <div class="glass-card p-4">
        <form method="GET" class="flex flex-wrap gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="🔍 Return #, Supplier…" class="input-crystal flex-1 min-w-48 py-2">
            <select name="status" class="input-crystal py-2 w-40">
                <option value="">All Statuses</option>
                <option value="draft" @selected(request('status')==='draft')>Draft</option>
                <option value="sent" @selected(request('status')==='sent')>Sent</option>
                <option value="credited" @selected(request('status')==='credited')>Credited</option>
                <option value="closed" @selected(request('status')==='closed')>Closed</option>
            </select>
            <button type="submit" class="btn-crystal">Search</button>
            <a href="{{ route('purchase-returns.index') }}" class="btn-outline">✕</a>
        </form>
    </div>

    <div class="glass-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr><th>Return #</th><th>Supplier</th><th>GRN Reference</th><th>Return Date</th><th>Reason</th><th>Status</th><th class="text-right">Total</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse($returns as $ret)
                    <tr>
                        <td class="font-mono font-bold text-sm" style="color:rgb(var(--brand-600))">{{ $ret->return_number }}</td>
                        <td class="font-semibold text-sm">{{ $ret->supplier->name }}</td>
                        <td class="font-mono text-sm">
                            @if($ret->grn)<a href="{{ route('grn.show', $ret->grn) }}" class="hover:underline" style="color:rgb(var(--brand-600))">{{ $ret->grn->grn_number }}</a>
                            @else <span style="color:var(--text-muted)">—</span>@endif
                        </td>
                        <td class="text-sm">{{ $ret->return_date->format('d M Y') }}</td>
                        <td class="text-sm max-w-xs truncate">{{ $ret->reason }}</td>
                        <td>{!! $ret->status_badge !!}</td>
                        <td class="text-right font-bold text-sm">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($ret->total,2) }}</td>
                        <td>
                            <div class="flex gap-2">
                                <a href="{{ route('purchase-returns.show', $ret) }}" class="btn-crystal btn-sm">👁 View</a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-12" style="color:var(--text-muted)">
                            <span class="text-5xl block mb-3">↩</span>
                            <p class="font-semibold">No purchase returns yet</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $returns->links() }}</div>
    </div>
</div>
@endsection
