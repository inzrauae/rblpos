<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductBatch extends Model
{
    protected $fillable = [
        'product_id','batch_number','purchase_date','cost_price',
        'selling_price','quantity','original_quantity',
        'expiry_date','supplier','notes','is_current'
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'expiry_date'   => 'date',
        'is_current'    => 'boolean',
        'cost_price'    => 'float',
        'selling_price' => 'float',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getMarginPercentAttribute(): float
    {
        if ($this->cost_price <= 0) return 0;
        return round((($this->selling_price - $this->cost_price) / $this->selling_price) * 100, 1);
    }
}
