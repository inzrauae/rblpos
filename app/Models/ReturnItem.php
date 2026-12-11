<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnItem extends Model
{
    protected $table = 'return_items';

    protected $fillable = [
        'return_order_id','order_item_id','product_id','batch_id',
        'product_name','quantity','unit_price','refund_amount',
        'condition','disposition','reason'
    ];

    protected $casts = ['unit_price' => 'float', 'refund_amount' => 'float'];

    public function returnOrder(): BelongsTo { return $this->belongsTo(ReturnOrder::class); }
    public function product(): BelongsTo     { return $this->belongsTo(Product::class); }
    public function batch(): BelongsTo       { return $this->belongsTo(ProductBatch::class, 'batch_id'); }

    public function getDispositionIconAttribute(): string
    {
        return match($this->disposition) {
            'restock'        => '📦',
            'damaged_stock'  => '⚠️',
            'dispose'        => '🗑️',
            'vendor_return'  => '🔙',
            default          => '📦',
        };
    }
}
