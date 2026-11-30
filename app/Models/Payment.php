<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'merchant_trade_no', 'amount', 'status', 'trade_no', 'rtn_code', 'rtn_msg',
        'payment_type', 'simulate_paid', 'paid_at', 'raw_response',
    ];

    protected $casts = [
        'simulate_paid' => 'boolean',
        'paid_at'       => 'datetime',
        'raw_response'  => 'array',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
