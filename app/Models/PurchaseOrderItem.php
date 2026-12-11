<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    protected $fillable = [
        'purchase_order_id','product_id','qty_ordered','qty_received',
        'unit_cost','line_total','notes',
    ];

    protected $casts = [
        'unit_cost'  => 'float',
        'line_total' => 'float',
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getQtyPendingAttribute(): int
    {
        return max(0, $this->qty_ordered - $this->qty_received);
    }

    public function getIsFullyReceivedAttribute(): bool
    {
        return $this->qty_received >= $this->qty_ordered;
    }
}
