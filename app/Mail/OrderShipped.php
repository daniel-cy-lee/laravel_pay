<?php

namespace App\Mail;

class OrderShipped extends OrderMail
{
    protected function subjectLine(): string
    {
        return "訂單 {$this->order->order_no} 已出貨";
    }

    protected function template(): string
    {
        return 'mail.orders.shipped';
    }
}
