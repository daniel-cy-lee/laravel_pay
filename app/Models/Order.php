<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_SHIPPED = 'shipped';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_REFUNDED = 'refunded';

    public const STATUS_LABELS = [
        self::STATUS_PENDING   => '待付款',
        self::STATUS_PAID      => '已付款',
        self::STATUS_SHIPPED   => '已出貨',
        self::STATUS_COMPLETED => '已完成',
        self::STATUS_CANCELLED => '已取消',
        self::STATUS_REFUNDED  => '已退款',
    ];

    protected $fillable = [
        'order_no', 'customer_name', 'customer_phone', 'customer_email', 'shipping_address',
        'note', 'total_amount', 'status', 'paid_at', 'shipped_at',
    ];

    protected $casts = [
        'paid_at'    => 'datetime',
        'shipped_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->order_no ??= 'ORD' . now()->format('YmdHis') . strtoupper(Str::random(6));
        });
    }

    public function getRouteKeyName(): string
    {
        return 'order_no';
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class)->latest('id');
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class)->latest('id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function isPayable(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /** 允許的狀態流轉（後台操作用） */
    public function nextStatuses(): array
    {
        return match ($this->status) {
            self::STATUS_PENDING => [self::STATUS_CANCELLED],
            self::STATUS_PAID    => [self::STATUS_SHIPPED, self::STATUS_CANCELLED],
            self::STATUS_SHIPPED => [self::STATUS_COMPLETED],
            default              => [],
        };
    }
}
