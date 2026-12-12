<div class="max-w-lg mx-auto">
    <form method="POST"
          action="{{ isset($user) ? route('users.update', $user) : route('users.store') }}"
          class="space-y-4">
        @csrf
        @if(isset($user)) @method('PUT') @endif

        @if($errors->any())
        <div class="glass-card p-4 border border-red-400/40">
            <ul class="text-sm text-red-400 space-y-1">
                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
        @endif

        <div class="glass-card p-6 space-y-4">
            <h3 class="font-bold text-base" style="color:var(--text-primary)">👤 Account Details</h3>

            <div>
                <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Full Name *</label>
                <input type="text" name="name" value="{{ old('name', $user->name ?? '') }}" required class="input-crystal">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Email Address *</label>
                <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}" required class="input-crystal">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">
                    Password {{ isset($user) ? '(leave blank to keep current)' : '*' }}
                </label>
                <input type="password" name="password" class="input-crystal"
                       {{ isset($user) ? '' : 'required' }} placeholder="Min. 8 characters">
            </div>
        </div>

        <div class="glass-card p-6 space-y-4">
            <h3 class="font-bold text-base" style="color:var(--text-primary)">🔑 Role & Access</h3>

            <div>
                <label class="block text-xs font-semibold mb-2" style="color:var(--text-muted)">Role *</label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    @foreach([
                        ['admin',   '👑', 'Admin',   'Full access including settings & user management', 'border-yellow-500/50 bg-yellow-500/10'],
                        ['manager', '📋', 'Manager', 'Access to reports, inventory & orders', 'border-blue-500/50 bg-blue-500/10'],
                        ['cashier', '🏷️','Cashier', 'POS terminal, basic orders & customers', 'border-green-500/50 bg-green-500/10'],
                    ] as [$val, $icon, $label, $desc, $activeClass])
                    <label class="cursor-pointer">
                        <input type="radio" name="role" value="{{ $val }}" class="sr-only peer"
                               {{ old('role', $user->role ?? 'cashier') === $val ? 'checked' : '' }}>
                        <div class="rounded-xl border-2 p-3 text-center transition-all duration-200
                                    border-transparent peer-checked:{{ $activeClass }}"
                             style="border-color: rgba(255,255,255,0.1);">
                            <div class="text-2xl mb-1">{{ $icon }}</div>
                            <div class="font-semibold text-sm" style="color:var(--text-primary)">{{ $label }}</div>
                            <div class="text-xs mt-1" style="color:var(--text-muted)">{{ $desc }}</div>
                        </div>
                    </label>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center gap-3 pt-1">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1"
                           @checked(old('is_active', $user->is_active ?? true))
                           class="w-4 h-4 accent-crystal-600">
                    <span class="text-sm font-medium" style="color:var(--text-primary)">Account Active</span>
                </label>
            </div>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="btn-crystal">
                ✅ {{ isset($user) ? 'Save Changes' : 'Create User' }}
            </button>
            <a href="{{ route('users.index') }}" class="btn-outline">Cancel</a>
        </div>
    </form>
</div>
