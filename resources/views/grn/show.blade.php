@extends('layouts.app')
@section('title','GRN: '.$grn->grn_number)
@section('page_title','📥 Goods Received Note')
@section('page_subtitle','{{ $grn->grn_number }}')

@section('header_actions')
<a href="{{ route('grn.print', $grn) }}" class="btn-outline" target="_blank">🖨️ Print GRN</a>
<a href="{{ route('purchase-returns.create', ['grn_id' => $grn->id]) }}" class="btn-outline">↩ Create Return</a>
<a href="{{ route('grn.index') }}" class="btn-outline">← Back</a>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-5">

        <div class="glass-card p-5">
            <div class="flex items-start justify-between mb-4">
                <div>
                    <p class="font-mono font-bold text-2xl" style="color:rgb(var(--brand-600))">{{ $grn->grn_number }}</p>
                    <p class="text-sm mt-1" style="color:var(--text-muted)">Received: {{ $grn->received_date->format('d M Y') }}</p>
                </div>
                <span class="badge badge-success">✅ {{ ucfirst($grn->status) }}</span>
            </div>
            <div class="grid grid-cols-2 gap-3 text-sm">
                <div><span style="color:var(--text-muted)">Supplier:</span> <span class="font-bold ml-1">{{ $grn->supplier->name }}</span></div>
                @if($grn->purchaseOrder)
                <div><span style="color:var(--text-muted)">PO Reference:</span>
                    <a href="{{ route('purchase-orders.show', $grn->purchaseOrder) }}" class="font-mono font-bold ml-1 hover:underline" style="color:rgb(var(--brand-600))">{{ $grn->purchaseOrder->po_number }}</a>
                </div>
                @endif
                @if($grn->invoice_number)
                <div><span style="color:var(--text-muted)">Invoice #:</span> <span class="font-mono ml-1">{{ $grn->invoice_number }}</span></div>
                @endif
                <div><span style="color:var(--text-muted)">Received By:</span> <span class="ml-1">{{ $grn->received_by ?? '—' }}</span></div>
                @if($grn->notes)
                <div class="col-span-2"><span style="color:var(--text-muted)">Notes:</span> <span class="ml-1">{{ $grn->notes }}</span></div>
                @endif
            </div>
        </div>

        <div class="glass-card overflow-hidden">
            <div class="px-5 py-3 border-b" style="border-color:var(--border)">
                <h3 class="font-bold text-sm" style="color:var(--text-primary)">📦 Items Received ({{ $grn->items->count() }})</h3>
            </div>
            <table class="data-table">
                <thead>
                    <tr><th>Product</th><th>Batch #</th><th class="text-right">Qty</th>
                    <th class="text-right">Unit Cost</th><th class="text-right">Sell Price</th><th class="text-right">Line Total</th></tr>
                </thead>
                <tbody>
                    @foreach($grn->items as $item)
                    <tr>
                        <td>
                            <p class="font-semibold text-sm" style="color:var(--text-primary)">{{ $item->product->name }}</p>
                            <p class="text-xs font-mono" style="color:var(--text-muted)">{{ $item->product->sku }}</p>
                        </td>
                        <td class="font-mono text-sm">{{ $item->batch_number ?? '—' }}</td>
                        <td class="text-right font-bold text-green-600">{{ $item->qty_received }}</td>
                        <td class="text-right text-sm">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($item->unit_cost, 2) }}</td>
                        <td class="text-right text-sm">{{ $item->selling_price ? ($settings['currency_symbol'] ?? 'Rs.').' '.number_format($item->selling_price,2) : '—' }}</td>
                        <td class="text-right font-bold" style="color:rgb(var(--brand-600))">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($item->line_total, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($grn->purchaseReturns->isNotEmpty())
        <div class="glass-card overflow-hidden">
            <div class="px-5 py-3 border-b" style="border-color:var(--border)">
                <h3 class="font-bold text-sm" style="color:var(--text-primary)">↩ Purchase Returns from this GRN</h3>
            </div>
            <table class="data-table">
                <thead><tr><th>Return #</th><th>Date</th><th>Status</th><th class="text-right">Total</th><th></th></tr></thead>
                <tbody>
                    @foreach($grn->purchaseReturns as $ret)
                    <tr>
                        <td class="font-mono font-bold text-sm" style="color:rgb(var(--brand-600))">{{ $ret->return_number }}</td>
                        <td>{{ $ret->return_date->format('d M Y') }}</td>
                        <td>{!! $ret->status_badge !!}</td>
                        <td class="text-right font-bold">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($ret->total,2) }}</td>
                        <td><a href="{{ route('purchase-returns.show', $ret) }}" class="btn-crystal btn-sm">View</a></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>

    <div class="space-y-5">
        <div class="glass-card p-5">
            <h3 class="font-bold text-sm uppercase tracking-wider mb-3" style="color:var(--text-muted)">💰 Financial</h3>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between font-bold text-base">
                    <span style="color:var(--text-primary)">Invoice Total</span>
                    <span style="color:rgb(var(--brand-600))">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($grn->invoice_total, 2) }}</span>
                </div>
            </div>
        </div>
        <a href="{{ route('purchase-returns.create', ['grn_id' => $grn->id]) }}" class="btn-outline w-full py-2.5 text-center block">↩ Return Items to Supplier</a>
        <a href="{{ route('grn.print', $grn) }}" class="btn-outline w-full py-2.5 text-center block" target="_blank">🖨️ Print GRN</a>
    </div>
</div>
@endsection
