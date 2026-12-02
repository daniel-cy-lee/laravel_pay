<?php

namespace App\Services;

use App\Mail\AdminOrderPaid;
use App\Mail\OrderCancelled;
use App\Mail\OrderMail;
use App\Mail\OrderPaid;
use App\Mail\OrderPlaced;
use App\Mail\OrderRefunded;
use App\Mail\OrderShipped;
use App\Models\Order;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * 訂單 email 通知。
 * - 一律在 DB transaction commit 之後才寄，避免寄出後資料又被 rollback。
 * - 寄信失敗只記 log，不影響下單、綠界回呼（必須回 1|OK）與後台操作。
 */
class OrderNotifier
{
    public function placed(Order $order): void
    {
        $this->toCustomer($order, new OrderPlaced($order));
    }

    public function paid(Order $order): void
    {
        $this->toCustomer($order, new OrderPaid($order));

        $admins = User::where('is_admin', true)->pluck('email')->filter()->all();
        if ($admins) {
            $this->send($admins, new AdminOrderPaid($order));
        }
    }

    public function shipped(Order $order): void
    {
        $this->toCustomer($order, new OrderShipped($order));
    }

    public function cancelled(Order $order): void
    {
        $this->toCustomer($order, new OrderCancelled($order));
    }

    public function refunded(Refund $refund): void
    {
        $this->toCustomer($refund->order, new OrderRefunded($refund->order, $refund));
    }

    private function toCustomer(Order $order, OrderMail $mail): void
    {
        $this->send($order->customer_email, $mail);
    }

    private function send(string|array $to, OrderMail $mail): void
    {
        DB::afterCommit(function () use ($to, $mail) {
            try {
                Mail::to($to)->send($mail);
            } catch (\Throwable $e) {
                Log::error('訂單通知信寄送失敗', [
                    'mail'  => class_basename($mail),
                    'order' => $mail->order->order_no,
                    'error' => $e->getMessage(),
                ]);
            }
        });
    }
}
