@extends('layouts.app')
@section('title','Goods Received Notes')
@section('page_title','📥 Goods Received Notes (GRN)')
@section('page_subtitle','Track stock received from suppliers')

@section('header_actions')
<a href="{{ route('grn.create') }}" class="btn-crystal">➕ Create GRN</a>
@endsection

@section('content')
<div class="space-y-4">
    <div class="glass-card p-4">
        <form method="GET" class="flex flex-wrap gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="🔍 GRN #, Invoice #, Supplier…" class="input-crystal flex-1 min-w-48 py-2">
            <button type="submit" class="btn-crystal">Search</button>
            <a href="{{ route('grn.index') }}" class="btn-outline">✕</a>
        </form>
    </div>

    <div class="glass-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>GRN Number</th><th>Supplier</th><th>PO Reference</th>
                        <th>Received Date</th><th>Invoice #</th><th class="text-right">Invoice Total</th>
                        <th>Status</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($grns as $grn)
                    <tr>
                        <td class="font-mono font-bold text-sm" style="color:rgb(var(--brand-600))">{{ $grn->grn_number }}</td>
                        <td class="font-semibold text-sm">{{ $grn->supplier->name }}</td>
                        <td class="font-mono text-sm">
                            @if($grn->purchaseOrder)
                            <a href="{{ route('purchase-orders.show', $grn->purchaseOrder) }}" class="hover:underline" style="color:rgb(var(--brand-600))">{{ $grn->purchaseOrder->po_number }}</a>
                            @else <span style="color:var(--text-muted)">Direct</span> @endif
                        </td>
                        <td class="text-sm">{{ $grn->received_date->format('d M Y') }}</td>
                        <td class="font-mono text-sm">{{ $grn->invoice_number ?? '—' }}</td>
                        <td class="text-right font-bold text-sm">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($grn->invoice_total, 2) }}</td>
                        <td><span class="badge badge-success">✅ {{ ucfirst($grn->status) }}</span></td>
                        <td>
                            <div class="flex gap-2">
                                <a href="{{ route('grn.show', $grn) }}" class="btn-crystal btn-sm">👁 View</a>
                                <a href="{{ route('purchase-returns.create', ['grn_id' => $grn->id]) }}" class="btn-outline btn-sm">↩ Return</a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-12" style="color:var(--text-muted)">
                            <span class="text-5xl block mb-3">📥</span>
                            <p class="font-semibold">No GRNs recorded yet</p>
                            <a href="{{ route('grn.create') }}" class="btn-crystal mt-4 inline-block">➕ Create First GRN</a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $grns->links() }}</div>
    </div>
</div>
@endsection
