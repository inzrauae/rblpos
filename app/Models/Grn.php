<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Grn extends Model
{
    protected $table = 'grns';

    protected $fillable = [
        'grn_number','purchase_order_id','supplier_id','received_date',
        'received_by','invoice_number','invoice_total','status','notes',
    ];

    protected $casts = [
        'received_date' => 'date',
        'invoice_total' => 'float',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(GrnItem::class);
    }

    public function purchaseReturns(): HasMany
    {
        return $this->hasMany(PurchaseReturn::class);
    }

    public function getTotalReceivedValueAttribute(): float
    {
        return (float) $this->items()->selectRaw('SUM(qty_received * unit_cost)')->value(DB::raw('SUM(qty_received * unit_cost)')) ?? 0;
    }

    public static function generateGrnNumber(): string
    {
        $maxNum = DB::table('grns')
            ->selectRaw('COALESCE(MAX(CAST(SUBSTRING(grn_number, 5) AS UNSIGNED)), 0) AS maxnum')
            ->value('maxnum');
        return 'GRN-' . str_pad((int)$maxNum + 1, 5, '0', STR_PAD_LEFT);
    }
}
