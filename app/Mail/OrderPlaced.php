<?php

namespace App\Mail;

class OrderPlaced extends OrderMail
{
    protected function subjectLine(): string
    {
        return "訂單 {$this->order->order_no} 已成立，請完成付款";
    }

    protected function template(): string
    {
        return 'mail.orders.placed';
    }
}
