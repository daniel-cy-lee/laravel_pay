<x-mail::message>
# 付款成功

{{ $order->customer_name }} 您好，我們已收到訂單 **{{ $order->order_no }}** 的付款（{{ $order->paid_at?->format('Y-m-d H:i') }}），將盡快為您安排出貨。

@include('mail.orders._items')

收件地址：{{ $order->shipping_address }}

<x-mail::button :url="$orderUrl">查看訂單</x-mail::button>

{{ config('app.name') }}
</x-mail::message>
