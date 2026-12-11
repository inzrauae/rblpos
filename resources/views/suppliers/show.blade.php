@extends('layouts.app')
@section('title','Supplier: '.$supplier->name)
@section('page_title','🏭 Supplier Details')
@section('page_subtitle','{{ $supplier->name }}')

@section('header_actions')
<a href="{{ route('purchase-orders.create', ['supplier_id' => $supplier->id]) }}" class="btn-crystal">📋 New PO</a>
<a href="{{ route('suppliers.edit', $supplier) }}" class="btn-outline">✏️ Edit</a>
<a href="{{ route('suppliers.index') }}" class="btn-outline">← Back</a>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <div class="lg:col-span-2 space-y-5">
        {{-- Contact Info --}}
        <div class="glass-card p-5">
            <h3 class="font-bold text-sm uppercase tracking-wider mb-4" style="color:var(--text-muted)">📋 Supplier Information</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                @if($supplier->contact_person)
                <div><span style="color:var(--text-muted)">Contact:</span> <span class="font-semibold ml-1">{{ $supplier->contact_person }}</span></div>
                @endif
                @if($supplier->phone)
                <div><span style="color:var(--text-muted)">Phone:</span> <span class="font-mono ml-1">{{ $supplier->phone }}</span></div>
                @endif
                @if($supplier->email)
                <div><span style="color:var(--text-muted)">Email:</span> <span class="ml-1">{{ $supplier->email }}</span></div>
                @endif
                @if($supplier->tax_number)
                <div><span style="color:var(--text-muted)">Tax #:</span> <span class="font-mono ml-1">{{ $supplier->tax_number }}</span></div>
                @endif
                @if($supplier->payment_terms)
                <div><span style="color:var(--text-muted)">Payment Terms:</span> <span class="ml-1">{{ $supplier->payment_terms }}</span></div>
                @endif
                @if($supplier->address)
                <div class="md:col-span-2"><span style="color:var(--text-muted)">Address:</span> <span class="ml-1">{{ $supplier->address }}</span></div>
                @endif
                @if($supplier->notes)
                <div class="md:col-span-2"><span style="color:var(--text-muted)">Notes:</span> <span class="ml-1">{{ $supplier->notes }}</span></div>
                @endif
            </div>
        </div>

        {{-- Recent POs --}}
        <div class="glass-card overflow-hidden">
            <div class="px-5 py-3 border-b flex items-center justify-between" style="border-color:var(--border)">
                <h3 class="font-bold text-sm" style="color:var(--text-primary)">📋 Recent Purchase Orders</h3>
                <a href="{{ route('purchase-orders.create', ['supplier_id' => $supplier->id]) }}" class="btn-crystal btn-sm">➕ New PO</a>
            </div>
            @if($supplier->purchaseOrders->isNotEmpty())
            <table class="data-table">
                <thead><tr><th>PO Number</th><th>Date</th><th>Status</th><th class="text-right">Total</th><th></th></tr></thead>
                <tbody>
                    @foreach($supplier->purchaseOrders as $po)
                    <tr>
                        <td class="font-mono font-bold text-sm" style="color:rgb(var(--brand-600))">{{ $po->po_number }}</td>
                        <td class="text-sm">{{ $po->order_date->format('d M Y') }}</td>
                        <td>{!! $po->status_badge !!}</td>
                        <td class="text-right font-bold text-sm">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($po->total, 2) }}</td>
                        <td><a href="{{ route('purchase-orders.show', $po) }}" class="btn-crystal btn-sm">View</a></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @else
            <p class="text-sm p-5" style="color:var(--text-muted)">No purchase orders yet.</p>
            @endif
        </div>
    </div>

    {{-- Sidebar --}}
    <div class="space-y-5">
        <div class="glass-card p-5">
            <h3 class="font-bold text-sm uppercase tracking-wider mb-3" style="color:var(--text-muted)">📊 Summary</h3>
            <div class="space-y-3 text-sm">
                <div class="flex justify-between">
                    <span style="color:var(--text-muted)">Status</span>
                    <span>@if($supplier->is_active)<span class="badge badge-success">✅ Active</span>@else<span class="badge badge-danger">❌ Inactive</span>@endif</span>
                </div>
                <div class="flex justify-between">
                    <span style="color:var(--text-muted)">Total POs</span>
                    <span class="font-bold">{{ $supplier->purchaseOrders->count() }}</span>
                </div>
                <div class="flex justify-between">
                    <span style="color:var(--text-muted)">Member Since</span>
                    <span>{{ $supplier->created_at->format('d M Y') }}</span>
                </div>
            </div>
        </div>
        <a href="{{ route('grn.create', ['supplier_id' => $supplier->id]) }}" class="btn-outline w-full py-2.5 text-center block">📦 Create GRN</a>
    </div>
</div>
@endsection
