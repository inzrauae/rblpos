@extends('layouts.app')
@section('title','Purchase Orders')
@section('page_title','📋 Purchase Orders')
@section('page_subtitle','Manage POs to suppliers')

@section('header_actions')
<a href="{{ route('purchase-orders.create') }}" class="btn-crystal">➕ New PO</a>
@endsection

@section('content')
<div class="space-y-4">

    {{-- Status filter tabs --}}
    <div class="glass-card p-3 flex flex-wrap gap-2">
        @php $allStatus = ['draft','sent','partial','received','cancelled']; @endphp
        <a href="{{ route('purchase-orders.index') }}"
           class="@if(!request('status')) btn-crystal @else btn-outline @endif btn-sm">
           All
        </a>
        @foreach($allStatus as $s)
        <a href="{{ route('purchase-orders.index', ['status'=>$s]+request()->except('status','page')) }}"
           class="@if(request('status')===$s) btn-crystal @else btn-outline @endif btn-sm">
            {{ ucfirst($s) }}
            @if(isset($statusCounts[$s]))
                <span class="ml-1 opacity-70">({{ $statusCounts[$s] }})</span>
            @endif
        </a>
        @endforeach
    </div>

    {{-- Search --}}
    <div class="glass-card p-4">
        <form method="GET" class="flex gap-3">
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="🔍 Search PO number or supplier…"
                   class="input-crystal flex-1 py-2">
            @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
            <button type="submit" class="btn-crystal">Search</button>
            <a href="{{ route('purchase-orders.index') }}" class="btn-outline">✕</a>
        </form>
    </div>

    {{-- Table --}}
    <div class="glass-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>PO Number</th>
                        <th>Supplier</th>
                        <th>Order Date</th>
                        <th>Expected</th>
                        <th>Status</th>
                        <th class="text-right">Total</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $po)
                    <tr>
                        <td class="font-mono font-bold text-sm" style="color:rgb(var(--brand-600))">{{ $po->po_number }}</td>
                        <td class="font-semibold text-sm">{{ $po->supplier->name }}</td>
                        <td class="text-sm">{{ $po->order_date->format('d M Y') }}</td>
                        <td class="text-sm">{{ $po->expected_date?->format('d M Y') ?? '—' }}</td>
                        <td>{!! $po->status_badge !!}</td>
                        <td class="text-right font-bold text-sm">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($po->total, 2) }}</td>
                        <td>
                            <div class="flex gap-2 justify-end">
                                <a href="{{ route('purchase-orders.show', $po) }}" class="btn-crystal btn-sm">👁 View</a>
                                @if(in_array($po->status, ['sent','partial','received']))
                                <a href="{{ route('grn.create', ['po_id' => $po->id]) }}" class="btn-outline btn-sm">📦 GRN</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-12" style="color:var(--text-muted)">
                            <span class="text-5xl block mb-3">📋</span>
                            <p class="font-semibold">No purchase orders found</p>
                            <a href="{{ route('purchase-orders.create') }}" class="btn-crystal mt-4 inline-block">➕ Create First PO</a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $orders->links() }}</div>
    </div>
</div>
@endsection
