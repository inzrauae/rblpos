<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id','product_id','batch_id','product_name','product_sku',
        'quantity','unit_price','unit_cost','discount_amount','promotion_discount',
        'line_total','returned_quantity'
    ];

    protected $casts = [
        'unit_price'         => 'float',
        'discount_amount'    => 'float',
        'promotion_discount' => 'float',
        'line_total'         => 'float',
    ];

    public function order(): BelongsTo    { return $this->belongsTo(Order::class); }
    public function product(): BelongsTo  { return $this->belongsTo(Product::class); }
    public function batch(): BelongsTo    { return $this->belongsTo(ProductBatch::class, 'batch_id'); }

    public function getReturnableQuantityAttribute(): int
    {
        return $this->quantity - $this->returned_quantity;
    }
}
