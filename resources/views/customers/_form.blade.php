<div class="max-w-xl mx-auto">
    <form method="POST" action="{{ isset($customer) ? route('customers.update', $customer) : route('customers.store') }}" class="space-y-4">
        @csrf
        @if(isset($customer)) @method('PUT') @endif
        @if($errors->any())
        <div class="glass-card p-4 border border-red-400/40">
            <ul class="text-sm text-red-400 space-y-1">
                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
        @endif
        <div class="glass-card p-6 space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Full Name *</label>
                    <input type="text" name="name" value="{{ old('name', $customer->name ?? '') }}" required class="input-crystal">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Phone</label>
                    <input type="tel" name="phone" value="{{ old('phone', $customer->phone ?? '') }}" class="input-crystal">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Email</label>
                    <input type="email" name="email" value="{{ old('email', $customer->email ?? '') }}" class="input-crystal">
                </div>
                <div class="col-span-2">
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Address</label>
                    <input type="text" name="address" value="{{ old('address', $customer->address ?? '') }}" class="input-crystal">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">City</label>
                    <input type="text" name="city" value="{{ old('city', $customer->city ?? '') }}" class="input-crystal">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Country</label>
                    <input type="text" name="country" value="{{ old('country', $customer->country ?? 'Sri Lanka') }}" class="input-crystal">
                </div>
                <div class="col-span-2">
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Notes</label>
                    <textarea name="notes" rows="2" class="input-crystal">{{ old('notes', $customer->notes ?? '') }}</textarea>
                </div>
            </div>
        </div>
        <div class="flex gap-3">
            <button type="submit" class="btn-crystal">✅ {{ isset($customer) ? 'Save Changes' : 'Add Customer' }}</button>
            <a href="{{ route('customers.index') }}" class="btn-outline">Cancel</a>
        </div>
    </form>
</div>
