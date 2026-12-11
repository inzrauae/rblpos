<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAdjustment extends Model
{
    protected $fillable = [
        'product_id','batch_id','type',
        'quantity_before','quantity_change','quantity_after',
        'reason','adjusted_by'
    ];

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function batch(): BelongsTo   { return $this->belongsTo(ProductBatch::class, 'batch_id'); }
}
