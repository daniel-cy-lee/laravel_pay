<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REFUNDED = 'refunded';

    public const STATUS_LABELS = [
        self::STATUS_PENDING  => '等待中',
        self::STATUS_PAID     => '成功',
        self::STATUS_FAILED   => '失敗',
        self::STATUS_REFUNDED => '已退款',
    ];

    protected $fillable = [
        'merchant_trade_no', 'amount', 'refunded_amount', 'status', 'trade_no', 'rtn_code', 'rtn_msg',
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

    public function refunds()
    {
        return $this->hasMany(Refund::class)->latest('id');
    }

    /** 尚可退款金額（只有付款成功、且未全額退款的付款可退） */
    public function refundableAmount(): int
    {
        return in_array($this->status, [self::STATUS_PAID, self::STATUS_REFUNDED], true)
            ? max(0, (int) $this->amount - (int) $this->refunded_amount)
            : 0;
    }
}
