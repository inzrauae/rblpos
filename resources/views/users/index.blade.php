@extends('layouts.app')
@section('title','User Management')
@section('page_title','👥 User Management')

@section('header_actions')
<a href="{{ route('users.create') }}" class="btn-crystal btn-sm">➕ New User</a>
@endsection

@section('content')
{{-- Stats --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    @foreach([
        ['👑','Admin',    'admin',   'text-yellow-500', $users->getCollection()->where('role','admin')->count()   ],
        ['📋','Manager',  'manager', 'text-blue-500',   $users->getCollection()->where('role','manager')->count() ],
        ['🏷️','Cashier', 'cashier', 'text-green-500',  $users->getCollection()->where('role','cashier')->count() ],
        ['✅','Active',   null,      'text-emerald-500', $users->getCollection()->where('is_active',true)->count() ],
    ] as [$icon,$label,$roleFilter,$color,$count])
    <div class="stat-card">
        <div class="text-2xl">{{ $icon }}</div>
        <div class="text-xl font-bold {{ $color }}">{{ $count }}</div>
        <div class="text-xs" style="color:var(--text-muted)">{{ $label }}</div>
    </div>
    @endforeach
</div>

{{-- Filters --}}
<div class="glass-card p-4 mb-5">
    <form method="GET" class="flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-48">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="🔍 Search name or email…" class="input-crystal">
        </div>
        <div>
            <select name="role" class="input-crystal">
                <option value="">All Roles</option>
                <option value="admin"   @selected(request('role')==='admin')>👑 Admin</option>
                <option value="manager" @selected(request('role')==='manager')>📋 Manager</option>
                <option value="cashier" @selected(request('role')==='cashier')>🏷️ Cashier</option>
            </select>
        </div>
        <button type="submit" class="btn-crystal btn-sm">Filter</button>
        @if(request()->hasAny(['search','role']))
        <a href="{{ route('users.index') }}" class="btn-outline btn-sm">Clear</a>
        @endif
    </form>
</div>

{{-- Table --}}
<div class="glass-card overflow-hidden">
    <table class="data-table">
        <thead>
            <tr>
                <th>User</th>
                <th>Role</th>
                <th>Status</th>
                <th>Last Login</th>
                <th>Joined</th>
                <th class="text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($users as $user)
            <tr>
                <td>
                    <div class="font-medium" style="color:var(--text-primary)">{{ $user->name }}</div>
                    <div class="text-xs" style="color:var(--text-muted)">{{ $user->email }}</div>
                </td>
                <td>
                    <span class="font-medium {{ $user->role_color }}">{{ $user->role_badge }}</span>
                </td>
                <td>
                    @if($user->is_active)
                        <span class="badge badge-success">✅ Active</span>
                    @else
                        <span class="badge badge-danger">⛔ Inactive</span>
                    @endif
                </td>
                <td class="text-sm" style="color:var(--text-muted)">
                    {{ $user->last_login_at?->diffForHumans() ?? 'Never' }}
                </td>
                <td class="text-sm" style="color:var(--text-muted)">
                    {{ $user->created_at->format('d M Y') }}
                </td>
                <td class="text-right">
                    <div class="flex items-center justify-end gap-2">
                        <a href="{{ route('users.edit', $user) }}" class="btn-outline btn-sm">✏️ Edit</a>
                        @if($user->id !== auth()->id())
                        <form method="POST" action="{{ route('users.toggle', $user) }}">
                            @csrf @method('PATCH')
                            <button class="btn-sm {{ $user->is_active ? 'btn-warning' : 'btn-success' }}">
                                {{ $user->is_active ? '⛔ Deactivate' : '✅ Activate' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('users.destroy', $user) }}"
                              onsubmit="return confirm('Delete {{ addslashes($user->name) }}?')">
                            @csrf @method('DELETE')
                            <button class="btn-danger btn-sm">🗑️</button>
                        </form>
                        @endif
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="text-center py-12" style="color:var(--text-muted)">👥 No users found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($users->hasPages())
<div class="mt-4">{{ $users->links() }}</div>
@endif
@endsection
