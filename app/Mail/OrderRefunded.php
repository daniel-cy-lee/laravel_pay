<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\Refund;
use Illuminate\Mail\Mailables\Content;

class OrderRefunded extends OrderMail
{
    public function __construct(Order $order, public Refund $refund)
    {
        parent::__construct($order);
    }

    protected function subjectLine(): string
    {
        return "訂單 {$this->order->order_no} 退款通知";
    }

    protected function template(): string
    {
        return 'mail.orders.refunded';
    }
}
