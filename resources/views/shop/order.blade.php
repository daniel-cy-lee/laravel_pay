@extends('layouts.app')
@section('title', '訂單 ' . $order->order_no)
@section('content')
@if (request('payment') === 'success')
    <div class="alert alert-success">付款成功，感謝您的訂購！</div>
@elseif (request('payment') === 'failed')
    <div class="alert alert-danger">付款失敗：{{ $order->payments->first()?->rtn_msg }}，您可以重新付款。</div>
@endif

<div class="card mb-4"><div class="card-body">
    <div class="d-flex justify-content-between flex-wrap gap-2">
        <div>
            <h4 class="mb-1">訂單編號：{{ $order->order_no }}</h4>
            <div class="text-muted small">下單時間：{{ $order->created_at->format('Y-m-d H:i') }}</div>
        </div>
        <div class="fs-5">@include('shop._status-badge', ['status' => $order->status, 'label' => $order->status_label])</div>
    </div>
    <hr>
    <div class="row small">
        <div class="col-md-6">收件人：{{ $order->customer_name }}（{{ $order->customer_phone }}）<br>Email：{{ $order->customer_email }}</div>
        <div class="col-md-6">地址：{{ $order->shipping_address }}<br>備註：{{ $order->note ?: '—' }}</div>
    </div>
</div></div>

<div class="table-responsive">
<table class="table bg-white">
    <thead><tr><th>商品</th><th class="text-end">單價</th><th class="text-end">數量</th><th class="text-end">小計</th></tr></thead>
    <tbody>
    @foreach ($order->items as $item)
        <tr><td>{{ $item->product_name }}</td><td class="text-end">{{ number_format($item->unit_price) }}</td>
            <td class="text-end">{{ $item->quantity }}</td><td class="text-end">{{ number_format($item->subtotal) }}</td></tr>
    @endforeach
    </tbody>
    <tfoot><tr><th colspan="3" class="text-end">總計</th><th class="text-end text-danger">NT$ {{ number_format($order->total_amount) }}</th></tr></tfoot>
</table>
</div>

@if ($order->isPayable())
    <form method="POST" action="{{ route('orders.pay', $order) }}" class="text-end">@csrf
        <button class="btn btn-success btn-lg">前往綠界信用卡付款</button>
    </form>
    @if (config('ecpay.stage'))
        <div class="alert alert-info mt-3 small mb-0">
            <strong>測試環境</strong>：測試卡號 <code>4311-9522-2222-2222</code>，有效期限填未來任一月年，安全碼 <code>222</code>，
            3D 驗證簡訊碼 <code>1234</code>。
        </div>
    @endif
@elseif ($order->paid_at)
    <p class="text-success text-end">已於 {{ $order->paid_at->format('Y-m-d H:i') }} 完成付款</p>
@endif
@if (($refunded = $order->payments->sum('refunded_amount')) > 0)
    <p class="text-end text-muted">已退款 NT$ {{ number_format($refunded) }}</p>
@endif
@endsection
