<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'category_id','type','name','sku','description',
        'unit','service_price','service_cost','low_stock_threshold','image','show_in_pos','is_active',
    ];

    public const TYPE_PRODUCT = 'product';
    public const TYPE_SERVICE = 'service';

    protected $casts = [
        'is_active'  => 'boolean',
        'show_in_pos'=> 'boolean',
        'service_price' => 'decimal:2',
        'service_cost'  => 'decimal:2',
    ];

    /** Stocked items (anything that is not a service). */
    public function scopeGoods($query)
    {
        return $query->where('type', '!=', self::TYPE_SERVICE);
    }

    public function scopeServices($query)
    {
        return $query->where('type', self::TYPE_SERVICE);
    }

    public function getIsServiceAttribute(): bool
    {
        return $this->type === self::TYPE_SERVICE;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(ProductBatch::class)->orderByDesc('created_at');
    }

    public function currentBatch(): ?ProductBatch
    {
        return $this->batches()->where('is_current', true)->where('quantity', '>', 0)->first();
    }

    public function getTotalStockAttribute(): int
    {
        return (int) $this->batches()->sum('quantity');
    }

    public function getCurrentPriceAttribute(): float
    {
        if ($this->is_service) {
            return (float) ($this->service_price ?? 0);
        }
        return (float) ($this->currentBatch()?->selling_price ?? 0);
    }

    public function getIsLowStockAttribute(): bool
    {
        if ($this->is_service) return false;
        return $this->total_stock <= $this->low_stock_threshold && $this->total_stock > 0;
    }

    public function getIsOutOfStockAttribute(): bool
    {
        if ($this->is_service) return false;
        return $this->total_stock <= 0;
    }

    public function getFullNameAttribute(): string
    {
        return $this->name;
    }
}
