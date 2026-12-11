@extends('layouts.app')
@section('title','Suppliers')
@section('page_title','🏭 Suppliers')
@section('page_subtitle','Manage your product suppliers & vendors')

@section('header_actions')
<a href="{{ route('suppliers.create') }}" class="btn-crystal">➕ New Supplier</a>
@endsection

@section('content')
<div class="space-y-4">

    {{-- Search --}}
    <div class="glass-card p-4">
        <form method="GET" class="flex flex-wrap gap-3 items-center">
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="🔍 Search by name, phone, email…"
                   class="input-crystal flex-1 min-w-48 py-2">
            <select name="status" class="input-crystal py-2 w-40">
                <option value="">All Suppliers</option>
                <option value="inactive" @selected(request('status')==='inactive')>Inactive</option>
            </select>
            <button type="submit" class="btn-crystal">🔍 Search</button>
            <a href="{{ route('suppliers.index') }}" class="btn-outline">✕ Clear</a>
        </form>
    </div>

    {{-- Table --}}
    <div class="glass-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Supplier Name</th>
                        <th>Contact Person</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th class="text-center">POs</th>
                        <th class="text-center">GRNs</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($suppliers as $supplier)
                    <tr>
                        <td>
                            <a href="{{ route('suppliers.show', $supplier) }}"
                               class="font-bold text-sm hover:underline" style="color:rgb(var(--brand-600))">
                                {{ $supplier->name }}
                            </a>
                        </td>
                        <td class="text-sm">{{ $supplier->contact_person ?? '—' }}</td>
                        <td class="font-mono text-sm">{{ $supplier->phone ?? '—' }}</td>
                        <td class="text-sm">{{ $supplier->email ?? '—' }}</td>
                        <td class="text-center"><span class="badge badge-gray">{{ $supplier->purchase_orders_count }}</span></td>
                        <td class="text-center"><span class="badge badge-gray">{{ $supplier->grns_count }}</span></td>
                        <td>
                            @if($supplier->is_active)
                                <span class="badge badge-success">✅ Active</span>
                            @else
                                <span class="badge badge-danger">❌ Inactive</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex gap-2">
                                <a href="{{ route('suppliers.show', $supplier) }}" class="btn-crystal btn-sm">👁 View</a>
                                <a href="{{ route('suppliers.edit', $supplier) }}" class="btn-outline btn-sm">✏️</a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-12" style="color:var(--text-muted)">
                            <span class="text-5xl block mb-3">🏭</span>
                            <p class="font-semibold">No suppliers found</p>
                            <a href="{{ route('suppliers.create') }}" class="btn-crystal mt-4 inline-block">➕ Add First Supplier</a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $suppliers->links() }}</div>
    </div>
</div>
@endsection
