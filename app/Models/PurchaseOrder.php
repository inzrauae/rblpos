<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class PurchaseOrder extends Model
{
    protected $fillable = [
        'po_number','supplier_id','status','order_date','expected_date',
        'subtotal','tax_amount','shipping_cost','total','notes',
        'created_by','sent_at','received_at',
    ];

    protected $casts = [
        'order_date'   => 'date',
        'expected_date'=> 'date',
        'sent_at'      => 'datetime',
        'received_at'  => 'datetime',
        'subtotal'     => 'float',
        'tax_amount'   => 'float',
        'shipping_cost'=> 'float',
        'total'        => 'float',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function grns(): HasMany
    {
        return $this->hasMany(Grn::class);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'draft'     => '<span class="badge badge-gray">📝 Draft</span>',
            'sent'      => '<span class="badge badge-warning">📤 Sent</span>',
            'partial'   => '<span class="badge badge-warning">📦 Partial</span>',
            'received'  => '<span class="badge badge-success">✅ Received</span>',
            'cancelled' => '<span class="badge badge-danger">❌ Cancelled</span>',
            default     => '<span class="badge badge-gray">Unknown</span>',
        };
    }

    public function getQtyOrderedAttribute(): int
    {
        return (int) $this->items()->sum('qty_ordered');
    }

    public function getQtyReceivedAttribute(): int
    {
        return (int) $this->items()->sum('qty_received');
    }

    public static function generatePoNumber(): string
    {
        $maxNum = DB::table('purchase_orders')
            ->selectRaw('COALESCE(MAX(CAST(SUBSTRING(po_number, 4) AS UNSIGNED)), 0) AS maxnum')
            ->value('maxnum');
        return 'PO-' . str_pad((int)$maxNum + 1, 5, '0', STR_PAD_LEFT);
    }
}
