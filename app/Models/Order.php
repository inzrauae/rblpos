<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'order_number','customer_id','customer_name','subtotal',
        'item_discounts','cart_discount','promotion_discount',
        'tax','total','amount_paid','change_given','status','notes','cashier_name',
        'edited_at','edited_by','promotion_id'
    ];

    protected $casts = [
        'subtotal'           => 'float',
        'item_discounts'     => 'float',
        'cart_discount'      => 'float',
        'promotion_discount' => 'float',
        'tax'                => 'float',
        'total'              => 'float',
        'amount_paid'        => 'float',
        'change_given'       => 'float',
        'edited_at'          => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class);
    }

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(ReturnOrder::class);
    }

    public function getBalanceDueAttribute(): float
    {
        return round(max(0, $this->total - $this->amount_paid), 2);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'pending'        => '<span class="badge badge-warning">⏳ Pending</span>',
            'completed'      => '<span class="badge badge-success">✅ Completed</span>',
            'partial_refund' => '<span class="badge badge-warning">⚠️ Partial Refund</span>',
            'refunded'       => '<span class="badge badge-danger">🔄 Refunded</span>',
            'void'           => '<span class="badge badge-gray">🚫 Void</span>',
            default          => '<span class="badge badge-gray">Unknown</span>',
        };
    }
}
