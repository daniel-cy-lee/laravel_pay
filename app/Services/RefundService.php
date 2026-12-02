<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * 後台退款。
 *
 * 目前為「模擬退款」：只更新資料庫，不呼叫綠界。
 * 之後串接綠界「信用卡請退款功能」(DoAction) 時，在標示 TODO 的位置
 * 先查詢交易階段，再依階段送出 N（放棄）/ E+N（取消+放棄）/ R（退刷），成功後才寫入 DB。
 */
class RefundService
{
    public function __construct(private OrderNotifier $notifier)
    {
    }

    public function refund(Payment $payment, int $amount, ?string $reason, ?User $admin): Refund
    {
        $refund = DB::transaction(function () use ($payment, $amount, $reason, $admin) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $order = Order::whereKey($payment->order_id)->lockForUpdate()->firstOrFail();

            $refundable = $payment->refundableAmount();
            if ($refundable <= 0) {
                throw ValidationException::withMessages(['amount' => '此筆付款沒有可退款的金額']);
            }
            if ($amount < 1 || $amount > $refundable) {
                throw ValidationException::withMessages(['amount' => "退款金額需介於 1 ~ {$refundable}"]);
            }

            // TODO: 串接綠界 DoAction API（測試環境不提供，需以正式帳號驗證）

            $refund = $payment->refunds()->create([
                'order_id' => $order->id,
                'admin_id' => $admin?->id,
                'amount'   => $amount,
                'reason'   => $reason,
                'status'   => Refund::STATUS_SUCCEEDED,
                'is_mock'  => true,
            ]);

            $payment->refunded_amount += $amount;
            if ($payment->refunded_amount >= $payment->amount) {
                $payment->status = Payment::STATUS_REFUNDED;
            }
            $payment->save();

            // 訂單所有付款都全額退完 → 訂單改為「已退款」
            $stillPaid = $order->payments()->where('status', Payment::STATUS_PAID)->exists();
            if (! $stillPaid) {
                // 尚未出貨的訂單不會再出貨，歸還庫存；已出貨／已完成的不動庫存；已取消的取消時已歸還
                if ($order->status === Order::STATUS_PAID) {
                    foreach ($order->items as $item) {
                        Product::whereKey($item->product_id)->increment('stock', $item->quantity);
                    }
                }
                $order->update(['status' => Order::STATUS_REFUNDED]);
            }

            return $refund;
        });

        $this->notifier->refunded($refund);

        return $refund;
    }
}
