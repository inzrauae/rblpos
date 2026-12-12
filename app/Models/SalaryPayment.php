<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalaryPayment extends Model
{
    public const METHODS = [
        'cash'          => 'Cash',
        'bank_transfer' => 'Bank Transfer',
        'card'          => 'Card',
        'digital_wallet'=> 'Digital Wallet',
    ];

    protected $fillable = [
        'user_id', 'worker_name', 'amount', 'paid_on', 'salary_month', 'method', 'notes', 'recorded_by',
    ];

    protected $casts = [
        'amount'  => 'float',
        'paid_on' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Total salaries paid between two dates (by payment date). */
    public static function totalBetween($from, $to): float
    {
        // Whole days: some databases keep a time on the date (00:00:00).
        return (float) static::whereBetween('paid_on', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->sum('amount');
    }

    public function getMethodLabelAttribute(): string
    {
        return self::METHODS[$this->method] ?? ucfirst($this->method);
    }
}
