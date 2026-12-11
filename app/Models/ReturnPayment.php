<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnPayment extends Model
{
    protected $table = 'return_payments';

    protected $fillable = ['return_order_id','method','amount','reference'];
    protected $casts    = ['amount' => 'float'];

    public function returnOrder(): BelongsTo { return $this->belongsTo(ReturnOrder::class); }
}
