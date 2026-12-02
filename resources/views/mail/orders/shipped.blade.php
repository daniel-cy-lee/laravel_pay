<x-mail::message>
# 訂單已出貨

{{ $order->customer_name }} 您好，您的訂單 **{{ $order->order_no }}** 已於 {{ $order->shipped_at?->format('Y-m-d H:i') }} 出貨，將寄送至：

{{ $order->shipping_address }}

@include('mail.orders._items')

<x-mail::button :url="$orderUrl">查看訂單</x-mail::button>

{{ config('app.name') }}
</x-mail::message>
