<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['name', 'icon', 'color', 'sku_prefix', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function getSkuPrefixAutoAttribute(): string
    {
        return $this->sku_prefix ?? strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $this->name), 0, 4));
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
