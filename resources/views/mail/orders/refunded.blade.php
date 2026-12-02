<x-mail::message>
# 退款通知

{{ $order->customer_name }} 您好，您的訂單 **{{ $order->order_no }}** 已辦理退款：

- 退款金額：**NT$ {{ number_format($refund->amount) }}**
- 訂單總額：NT$ {{ number_format($order->total_amount) }}
@if ($refund->reason)
- 退款原因：{{ $refund->reason }}
@endif

款項將退回您原付款的信用卡，實際入帳時間依發卡銀行作業為準（通常約 7～14 個工作天）。

<x-mail::button :url="$orderUrl">查看訂單</x-mail::button>

{{ config('app.name') }}
</x-mail::message>
