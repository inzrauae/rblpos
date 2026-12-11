@extends('layouts.app')
@section('title','Edit Supplier')
@section('page_title','✏️ Edit Supplier')
@section('page_subtitle','{{ $supplier->name }}')

@section('header_actions')
<a href="{{ route('suppliers.show', $supplier) }}" class="btn-outline">← Back</a>
@endsection

@section('content')
@if($errors->any())
<div class="mb-4 px-5 py-4 rounded-xl text-sm" style="background:rgb(var(--danger) / 0.10);border:1px solid rgb(var(--danger) / 0.3);color:rgb(var(--danger));">
    <p class="font-bold mb-1">⚠️ Please fix the errors below:</p>
    <ul class="list-disc list-inside">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

<form method="POST" action="{{ route('suppliers.update', $supplier) }}">
@csrf @method('PUT')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <div class="lg:col-span-2 space-y-5">
        <div class="glass-card p-5">
            <h3 class="font-bold text-base mb-4" style="color:var(--text-heading)">🏭 Supplier Details</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="form-label">Supplier Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" required value="{{ old('name', $supplier->name) }}" class="input-crystal py-2 w-full">
                </div>
                <div>
                    <label class="form-label">Contact Person</label>
                    <input type="text" name="contact_person" value="{{ old('contact_person', $supplier->contact_person) }}" class="input-crystal py-2 w-full">
                </div>
                <div>
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $supplier->phone) }}" class="input-crystal py-2 w-full">
                </div>
                <div>
                    <label class="form-label">Email</label>
                    <input type="email" name="email" value="{{ old('email', $supplier->email) }}" class="input-crystal py-2 w-full">
                </div>
                <div>
                    <label class="form-label">VAT / Tax Number</label>
                    <input type="text" name="tax_number" value="{{ old('tax_number', $supplier->tax_number) }}" class="input-crystal py-2 w-full">
                </div>
                <div class="md:col-span-2">
                    <label class="form-label">Address</label>
                    <textarea name="address" rows="2" class="input-crystal py-2 w-full">{{ old('address', $supplier->address) }}</textarea>
                </div>
                <div>
                    <label class="form-label">Payment Terms</label>
                    <input type="text" name="payment_terms" value="{{ old('payment_terms', $supplier->payment_terms) }}" class="input-crystal py-2 w-full">
                </div>
                <div class="md:col-span-2">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" rows="3" class="input-crystal py-2 w-full">{{ old('notes', $supplier->notes) }}</textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="space-y-5">
        <div class="glass-card p-5">
            <h3 class="font-bold text-base mb-4" style="color:var(--text-heading)">⚙️ Settings</h3>
            <label class="flex items-center gap-3 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $supplier->is_active) ? 'checked' : '' }} class="w-4 h-4 accent-crystal-600">
                <span class="text-sm font-semibold" style="color:var(--text-primary)">Active Supplier</span>
            </label>
        </div>
        <button type="submit" class="btn-crystal w-full py-3 font-bold">💾 Save Changes</button>
        <a href="{{ route('suppliers.show', $supplier) }}" class="btn-outline w-full py-2.5 text-center block">Cancel</a>
        <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}"
              onsubmit="return confirm('Delete this supplier? This cannot be undone.')">
            @csrf @method('DELETE')
            <button type="submit" class="btn-outline w-full py-2 text-red-500">🗑 Delete Supplier</button>
        </form>
    </div>
</div>
</form>
@endsection
