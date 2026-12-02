<?php

namespace App\Mail;

class AdminOrderPaid extends OrderMail
{
    protected function subjectLine(): string
    {
        return "新訂單已付款：{$this->order->order_no}（NT$ " . number_format($this->order->total_amount) . "）";
    }

    protected function template(): string
    {
        return 'mail.orders.admin-paid';
    }
}
