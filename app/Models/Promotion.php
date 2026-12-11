<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promotion extends Model
{
    protected $fillable = [
        'name','code','type','value','applicable_to',
        'category_ids','product_ids','customer_tiers',
        'start_date','end_date','is_active','usage_count','max_usage',
        'max_usage_per_customer','min_purchase_amount','buy_quantity',
        'get_quantity','get_product_id','package_products','description'
    ];

    protected $casts = [
        'category_ids'     => 'array',
        'product_ids'      => 'array',
        'customer_tiers'   => 'array',
        'package_products' => 'array',
        'is_active'        => 'boolean',
        'start_date'       => 'date',
        'end_date'         => 'date',
        'value'            => 'float',
        'min_purchase_amount' => 'float',
    ];

    public function getTypeIconAttribute(): string
    {
        return match($this->type) {
            'percentage'       => '🏷️',
            'fixed_amount'     => '💰',
            'buy_x_get_y'      => '🎁',
            'package'          => '📦',
            'category_discount'=> '🗂️',
            'min_purchase'     => '🛒',
            default            => '🎉',
        };
    }

    public function getTypeLabelAttribute(): string
    {
        return match($this->type) {
            'percentage'       => 'Percentage Off',
            'fixed_amount'     => 'Fixed Amount Off',
            'buy_x_get_y'      => 'Buy X Get Y Free',
            'package'          => 'Package Deal',
            'category_discount'=> 'Category Discount',
            'min_purchase'     => 'Min Purchase Discount',
            default            => $this->type,
        };
    }

    public function getIsActiveNowAttribute(): bool
    {
        $today = now()->toDateString();
        return $this->is_active
            && ($this->start_date === null || $this->start_date->toDateString() <= $today)
            && ($this->end_date === null   || $this->end_date->toDateString()   >= $today)
            && ($this->max_usage === null || $this->usage_count < $this->max_usage);
    }
}
