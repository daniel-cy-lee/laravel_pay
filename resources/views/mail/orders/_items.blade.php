<x-mail::table>
| 商品 | 單價 | 數量 | 小計 |
|:-----|-----:|-----:|-----:|
@foreach ($order->items as $item)
| {{ $item->product_name }} | {{ number_format($item->unit_price) }} | {{ $item->quantity }} | {{ number_format($item->subtotal) }} |
@endforeach
| **總計** | | | **NT$ {{ number_format($order->total_amount) }}** |
</x-mail::table>
