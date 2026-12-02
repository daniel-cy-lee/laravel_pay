<x-mail::message>
# 訂單已成立

{{ $order->customer_name }} 您好，感謝您的訂購！您的訂單 **{{ $order->order_no }}** 已成立，目前**尚未付款**。

@include('mail.orders._items')

收件地址：{{ $order->shipping_address }}

<x-mail::button :url="$orderUrl">前往付款</x-mail::button>

若您已完成付款，請忽略此信。

{{ config('app.name') }}
</x-mail::message>
