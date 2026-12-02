<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Refund extends Model
{
    public const STATUS_SUCCEEDED = 'succeeded';

    protected $fillable = ['order_id', 'payment_id', 'admin_id', 'amount', 'reason', 'status', 'is_mock'];

    protected $casts = ['is_mock' => 'boolean'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
