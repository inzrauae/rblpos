<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'code','name','email','phone','address','city','country',
        'loyalty_points','total_spent','total_orders','tier','notes','is_active'
    ];

    protected $casts = [
        'loyalty_points' => 'float',
        'total_spent'    => 'float',
        'is_active'      => 'boolean',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->orderByDesc('created_at');
    }

    public function updateTier(): void
    {
        $this->tier = match(true) {
            $this->total_spent >= 5000  => 'platinum',
            $this->total_spent >= 2000  => 'gold',
            $this->total_spent >= 500   => 'silver',
            default                     => 'bronze',
        };
        $this->save();
    }

    public function getTierBadgeClassAttribute(): string
    {
        return match($this->tier) {
            'platinum' => 'badge-crystal',
            'gold'     => 'badge-warning',
            'silver'   => 'badge-gray',
            default    => 'badge-info',
        };
    }

    public function getTierIconAttribute(): string
    {
        return match($this->tier) {
            'platinum' => '💎',
            'gold'     => '🥇',
            'silver'   => '🥈',
            default    => '🥉',
        };
    }
}
