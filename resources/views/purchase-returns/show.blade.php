@extends('layouts.app')
@section('title','Return: '.$purchaseReturn->return_number)
@section('page_title','↩ Purchase Return')
@section('page_subtitle','{{ $purchaseReturn->return_number }}')

@section('header_actions')
<a href="{{ route('purchase-returns.print', $purchaseReturn) }}" class="btn-outline" target="_blank">🖨️ Print Debit Note</a>
<a href="{{ route('purchase-returns.index') }}" class="btn-outline">← Back</a>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-5">
        <div class="glass-card p-5">
            <div class="flex items-start justify-between mb-4">
                <div>
                    <p class="font-mono font-bold text-2xl text-red-500">{{ $purchaseReturn->return_number }}</p>
                    <p class="text-sm mt-1" style="color:var(--text-muted)">Return Date: {{ $purchaseReturn->return_date->format('d M Y') }}</p>
                </div>
                {!! $purchaseReturn->status_badge !!}
            </div>
            <div class="grid grid-cols-2 gap-3 text-sm">
                <div><span style="color:var(--text-muted)">Supplier:</span> <span class="font-bold ml-1">{{ $purchaseReturn->supplier->name }}</span></div>
                @if($purchaseReturn->grn)
                <div><span style="color:var(--text-muted)">GRN:</span>
                    <a href="{{ route('grn.show', $purchaseReturn->grn) }}" class="font-mono font-bold ml-1 hover:underline" style="color:rgb(var(--brand-600))">{{ $purchaseReturn->grn->grn_number }}</a>
                </div>
                @endif
                <div><span style="color:var(--text-muted)">Reason:</span> <span class="ml-1">{{ $purchaseReturn->reason }}</span></div>
                <div><span style="color:var(--text-muted)">Created By:</span> <span class="ml-1">{{ $purchaseReturn->created_by ?? '—' }}</span></div>
                @if($purchaseReturn->notes)
                <div class="col-span-2"><span style="color:var(--text-muted)">Notes:</span> <span class="ml-1">{{ $purchaseReturn->notes }}</span></div>
                @endif
            </div>
        </div>

        <div class="glass-card overflow-hidden">
            <div class="px-5 py-3 border-b" style="border-color:var(--border)">
                <h3 class="font-bold text-sm" style="color:var(--text-primary)">📦 Returned Items</h3>
            </div>
            <table class="data-table">
                <thead><tr><th>Product</th><th class="text-right">Qty Returned</th><th class="text-right">Unit Cost</th><th class="text-right">Line Total</th><th>Reason</th></tr></thead>
                <tbody>
                    @foreach($purchaseReturn->items as $item)
                    <tr>
                        <td>
                            <p class="font-semibold text-sm" style="color:var(--text-primary)">{{ $item->product->name }}</p>
                            <p class="text-xs font-mono" style="color:var(--text-muted)">{{ $item->product->sku }}</p>
                        </td>
                        <td class="text-right font-bold text-red-500">{{ $item->qty_returned }}</td>
                        <td class="text-right text-sm">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($item->unit_cost,2) }}</td>
                        <td class="text-right font-bold text-red-500">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($item->line_total,2) }}</td>
                        <td class="text-sm" style="color:var(--text-muted)">{{ $item->reason ?? '—' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="space-y-5">
        <div class="glass-card p-5">
            <h3 class="font-bold text-sm uppercase tracking-wider mb-3" style="color:var(--text-muted)">💰 Total</h3>
            <div class="flex justify-between font-bold text-xl">
                <span style="color:var(--text-primary)">Debit Note</span>
                <span class="text-red-500">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($purchaseReturn->total,2) }}</span>
            </div>
        </div>

        {{-- Status Update --}}
        <div class="glass-card p-5">
            <h3 class="font-bold text-sm uppercase tracking-wider mb-3" style="color:var(--text-muted)">🔄 Update Status</h3>
            <form method="POST" action="{{ route('purchase-returns.status', $purchaseReturn) }}" class="space-y-3">
                @csrf
                <select name="status" class="input-crystal py-2 w-full">
                    <option value="draft" @selected($purchaseReturn->status==='draft')>📝 Draft</option>
                    <option value="sent" @selected($purchaseReturn->status==='sent')>📤 Sent to Supplier</option>
                    <option value="credited" @selected($purchaseReturn->status==='credited')>✅ Credited</option>
                    <option value="closed" @selected($purchaseReturn->status==='closed')>🔒 Closed</option>
                </select>
                <button type="submit" class="btn-crystal w-full py-2">💾 Update Status</button>
            </form>
        </div>
        <a href="{{ route('purchase-returns.print', $purchaseReturn) }}" class="btn-outline w-full py-2.5 text-center block" target="_blank">🖨️ Print Debit Note</a>
    </div>
</div>
@endsection
