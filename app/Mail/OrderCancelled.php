<?php

namespace App\Mail;

class OrderCancelled extends OrderMail
{
    protected function subjectLine(): string
    {
        return "訂單 {$this->order->order_no} 已取消";
    }

    protected function template(): string
    {
        return 'mail.orders.cancelled';
    }
}
