<x-mail::message>
# 新訂單已付款，請安排出貨

- 訂單編號：**{{ $order->order_no }}**
- 付款時間：{{ $order->paid_at?->format('Y-m-d H:i:s') }}
- 收件人：{{ $order->customer_name }}（{{ $order->customer_phone }}）
- Email：{{ $order->customer_email }}
- 地址：{{ $order->shipping_address }}
- 備註：{{ $order->note ?: '—' }}

@include('mail.orders._items')

<x-mail::button :url="route('admin.orders.show', $order)">到後台處理</x-mail::button>
</x-mail::message>
