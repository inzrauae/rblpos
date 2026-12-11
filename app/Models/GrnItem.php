<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GrnItem extends Model
{
    protected $fillable = [
        'grn_id','purchase_order_item_id','product_id','product_batch_id',
        'qty_received','unit_cost','selling_price','line_total',
        'batch_number','expiry_date',
    ];

    protected $casts = [
        'expiry_date'   => 'date',
        'unit_cost'     => 'float',
        'selling_price' => 'float',
        'line_total'    => 'float',
    ];

    public function grn(): BelongsTo
    {
        return $this->belongsTo(Grn::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function purchaseOrderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ProductBatch::class, 'product_batch_id');
    }
}
