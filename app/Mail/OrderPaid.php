<?php

namespace App\Mail;

class OrderPaid extends OrderMail
{
    protected function subjectLine(): string
    {
        return "訂單 {$this->order->order_no} 付款成功";
    }

    protected function template(): string
    {
        return 'mail.orders.paid';
    }
}
