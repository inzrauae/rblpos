<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderPayment extends Model
{
    protected $fillable = ['order_id','method','amount','reference','card_last_four'];
    protected $casts    = ['amount' => 'float'];

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }

    public function getMethodIconAttribute(): string
    {
        return match($this->method) {
            'cash'           => '💵',
            'card'           => '💳',
            'digital_wallet' => '📱',
            'bank_transfer'  => '🏦',
            default          => '💰',
        };
    }

    public function getMethodLabelAttribute(): string
    {
        return match($this->method) {
            'cash'           => 'Cash',
            'card'           => 'Card' . ($this->card_last_four ? " ****{$this->card_last_four}" : ''),
            'digital_wallet' => 'Digital Wallet',
            'bank_transfer'  => 'Bank Transfer',
            default          => ucfirst($this->method),
        };
    }
}
