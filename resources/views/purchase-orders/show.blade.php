@extends('layouts.app')
@section('title','PO: '.$purchaseOrder->po_number)
@section('page_title','📋 Purchase Order')
@section('page_subtitle','{{ $purchaseOrder->po_number }}')

@section('header_actions')
<a href="{{ route('purchase-orders.print', $purchaseOrder) }}" class="btn-outline" target="_blank">🖨️ Print PO</a>
@if(in_array($purchaseOrder->status, ['sent','partial','received']))
<a href="{{ route('grn.create', ['po_id' => $purchaseOrder->id]) }}" class="btn-crystal">📦 Create GRN</a>
@endif
<a href="{{ route('purchase-orders.index') }}" class="btn-outline">← Back</a>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-5">

        {{-- PO Info --}}
        <div class="glass-card p-5">
            <div class="flex items-start justify-between mb-4">
                <div>
                    <p class="font-mono font-bold text-2xl" style="color:rgb(var(--brand-600))">{{ $purchaseOrder->po_number }}</p>
                    <p class="text-sm mt-1" style="color:var(--text-muted)">Created: {{ $purchaseOrder->created_at->format('d M Y H:i') }}</p>
                </div>
                <div class="text-right">
                    {!! $purchaseOrder->status_badge !!}
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3 text-sm">
                <div><span style="color:var(--text-muted)">Supplier:</span> <span class="font-bold ml-1">{{ $purchaseOrder->supplier->name }}</span></div>
                <div><span style="color:var(--text-muted)">Order Date:</span> <span class="ml-1">{{ $purchaseOrder->order_date->format('d M Y') }}</span></div>
                <div><span style="color:var(--text-muted)">Expected:</span> <span class="ml-1">{{ $purchaseOrder->expected_date?->format('d M Y') ?? '—' }}</span></div>
                <div><span style="color:var(--text-muted)">Created By:</span> <span class="ml-1">{{ $purchaseOrder->created_by ?? '—' }}</span></div>
                @if($purchaseOrder->notes)
                <div class="col-span-2"><span style="color:var(--text-muted)">Notes:</span> <span class="ml-1">{{ $purchaseOrder->notes }}</span></div>
                @endif
            </div>
        </div>

        {{-- Items --}}
        <div class="glass-card overflow-hidden">
            <div class="px-5 py-3 border-b" style="border-color:var(--border)">
                <h3 class="font-bold text-sm" style="color:var(--text-primary)">📦 Order Items ({{ $purchaseOrder->items->count() }})</h3>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th class="text-right">Qty Ordered</th>
                        <th class="text-right">Qty Received</th>
                        <th class="text-right">Unit Cost</th>
                        <th class="text-right">Line Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($purchaseOrder->items as $item)
                    <tr>
                        <td>
                            <p class="font-semibold text-sm" style="color:var(--text-primary)">{{ $item->product->name }}</p>
                            <p class="text-xs font-mono" style="color:var(--text-muted)">{{ $item->product->sku }}</p>
                        </td>
                        <td class="text-right font-bold">{{ $item->qty_ordered }}</td>
                        <td class="text-right text-green-600 font-bold">{{ $item->qty_received }}</td>
                        <td class="text-right text-sm">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($item->unit_cost, 2) }}</td>
                        <td class="text-right font-bold" style="color:rgb(var(--brand-600))">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($item->line_total, 2) }}</td>
                        <td>
                            @if($item->is_fully_received)<span class="badge badge-success">✅ Full</span>
                            @elseif($item->qty_received > 0)<span class="badge badge-warning">📦 Partial</span>
                            @else<span class="badge badge-gray">⏳ Pending</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- GRNs --}}
        @if($purchaseOrder->grns->isNotEmpty())
        <div class="glass-card overflow-hidden">
            <div class="px-5 py-3 border-b" style="border-color:var(--border)">
                <h3 class="font-bold text-sm" style="color:var(--text-primary)">📥 Goods Received Notes</h3>
            </div>
            <table class="data-table">
                <thead><tr><th>GRN #</th><th>Date</th><th>Invoice #</th><th class="text-right">Total</th><th></th></tr></thead>
                <tbody>
                    @foreach($purchaseOrder->grns as $grn)
                    <tr>
                        <td class="font-mono font-bold text-sm" style="color:rgb(var(--brand-600))">{{ $grn->grn_number }}</td>
                        <td>{{ $grn->received_date->format('d M Y') }}</td>
                        <td class="font-mono text-sm">{{ $grn->invoice_number ?? '—' }}</td>
                        <td class="text-right font-bold">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($grn->invoice_total, 2) }}</td>
                        <td><a href="{{ route('grn.show', $grn) }}" class="btn-crystal btn-sm">View</a></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>

    {{-- Sidebar --}}
    <div class="space-y-5">
        {{-- Financial Summary --}}
        <div class="glass-card p-5">
            <h3 class="font-bold text-sm uppercase tracking-wider mb-3" style="color:var(--text-muted)">💰 Financial</h3>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between"><span style="color:var(--text-muted)">Subtotal</span><span>{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($purchaseOrder->subtotal, 2) }}</span></div>
                @if($purchaseOrder->shipping_cost > 0)
                <div class="flex justify-between"><span style="color:var(--text-muted)">Shipping</span><span>{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($purchaseOrder->shipping_cost, 2) }}</span></div>
                @endif
                <div class="border-t pt-2 flex justify-between font-bold text-base" style="border-color:var(--border)">
                    <span style="color:var(--text-primary)">TOTAL</span>
                    <span style="color:rgb(var(--brand-600))">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($purchaseOrder->total, 2) }}</span>
                </div>
            </div>
        </div>

        {{-- Actions --}}
        <div class="glass-card p-5 space-y-3">
            <h3 class="font-bold text-sm uppercase tracking-wider mb-1" style="color:var(--text-muted)">⚡ Actions</h3>
            @if($purchaseOrder->status === 'draft')
            <form method="POST" action="{{ route('purchase-orders.send', $purchaseOrder) }}">
                @csrf
                <button type="submit" class="btn-crystal w-full py-2">📤 Mark as Sent</button>
            </form>
            @endif
            @if(in_array($purchaseOrder->status, ['draft','sent']))
            <form method="POST" action="{{ route('purchase-orders.cancel', $purchaseOrder) }}"
                  onsubmit="return confirm('Cancel this PO?')">
                @csrf
                <button type="submit" class="btn-outline w-full py-2 text-red-500">❌ Cancel PO</button>
            </form>
            @endif
            @if(in_array($purchaseOrder->status, ['sent','partial','received']))
            <a href="{{ route('grn.create', ['po_id' => $purchaseOrder->id]) }}" class="btn-crystal w-full py-2.5 text-center block">📦 Create GRN</a>
            @endif
            <a href="{{ route('purchase-orders.print', $purchaseOrder) }}" class="btn-outline w-full py-2 text-center block" target="_blank">🖨️ Print PO</a>
            @if($purchaseOrder->status === 'draft')
            <form method="POST" action="{{ route('purchase-orders.destroy', $purchaseOrder) }}"
                  onsubmit="return confirm('Delete this PO permanently?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn-outline w-full py-2 text-red-500">🗑 Delete Draft</button>
            </form>
            @endif
        </div>
    </div>
</div>
@endsection
