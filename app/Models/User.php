<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active', 'last_login_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at'     => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    public function isAdmin(): bool    { return $this->role === 'admin'; }
    public function isManager(): bool  { return in_array($this->role, ['admin', 'manager']); }
    public function isCashier(): bool  { return true; } // all roles can use POS

    public function getRoleBadgeAttribute(): string
    {
        return match($this->role) {
            'admin'   => '👑 Admin',
            'manager' => '📋 Manager',
            default   => '🏷️ Cashier',
        };
    }

    public function getRoleColorAttribute(): string
    {
        return match($this->role) {
            'admin'   => 'text-yellow-500',
            'manager' => 'text-blue-500',
            default   => 'text-green-500',
        };
    }
}

