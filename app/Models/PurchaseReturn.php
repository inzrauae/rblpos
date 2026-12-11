<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class PurchaseReturn extends Model
{
    protected $fillable = [
        'return_number','supplier_id','grn_id','purchase_order_id',
        'status','return_date','reason','total','notes','created_by',
    ];

    protected $casts = [
        'return_date' => 'date',
        'total'       => 'float',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function grn(): BelongsTo
    {
        return $this->belongsTo(Grn::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseReturnItem::class);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'draft'    => '<span class="badge badge-gray">📝 Draft</span>',
            'sent'     => '<span class="badge badge-warning">📤 Sent to Supplier</span>',
            'credited' => '<span class="badge badge-success">✅ Credited</span>',
            'closed'   => '<span class="badge badge-gray">🔒 Closed</span>',
            default    => '<span class="badge badge-gray">Unknown</span>',
        };
    }

    public static function generateReturnNumber(): string
    {
        $maxNum = DB::table('purchase_returns')
            ->selectRaw('COALESCE(MAX(CAST(SUBSTRING(return_number, 5) AS UNSIGNED)), 0) AS maxnum')
            ->value('maxnum');
        return 'PRN-' . str_pad((int)$maxNum + 1, 5, '0', STR_PAD_LEFT);
    }
}
