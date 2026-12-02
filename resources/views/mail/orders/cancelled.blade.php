<x-mail::message>
# 訂單已取消

{{ $order->customer_name }} 您好，您的訂單 **{{ $order->order_no }}** 已取消。

@if ($order->paid_at)
此訂單已完成刷卡，我們將為您辦理退款，款項退回時間依發卡銀行作業為準。
@endif

@include('mail.orders._items')

如有任何疑問，歡迎與我們聯繫。

{{ config('app.name') }}
</x-mail::message>
