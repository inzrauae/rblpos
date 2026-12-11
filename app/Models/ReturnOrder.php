<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReturnOrder extends Model
{
    protected $table = 'return_orders';

    protected $fillable = [
        'return_number','order_id','order_number','customer_id','customer_name',
        'subtotal','refund_amount','reason','notes','status','processed_by'
    ];

    protected $casts = [
        'subtotal'      => 'float',
        'refund_amount' => 'float',
    ];

    public function order(): BelongsTo    { return $this->belongsTo(Order::class); }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }

    public function items(): HasMany
    {
        return $this->hasMany(ReturnItem::class, 'return_order_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ReturnPayment::class, 'return_order_id');
    }
}
