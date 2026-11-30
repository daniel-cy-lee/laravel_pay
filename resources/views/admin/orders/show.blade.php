@extends('layouts.app')
@section('title', '訂單 ' . $order->order_no)
@section('content')
<a href="{{ route('admin.orders.index') }}" class="btn btn-link px-0 mb-2">&larr; 返回訂單列表</a>

<div class="row g-4">
<div class="col-lg-8">
    <div class="card mb-4"><div class="card-body">
        <div class="d-flex justify-content-between">
            <h4>{{ $order->order_no }}</h4>
            <div class="fs-5">@include('shop._status-badge', ['status' => $order->status, 'label' => $order->status_label])</div>
        </div>
        <dl class="row small mb-0">
            <dt class="col-sm-3">收件人</dt><dd class="col-sm-9">{{ $order->customer_name }}</dd>
            <dt class="col-sm-3">電話</dt><dd class="col-sm-9">{{ $order->customer_phone }}</dd>
            <dt class="col-sm-3">Email</dt><dd class="col-sm-9">{{ $order->customer_email }}</dd>
            <dt class="col-sm-3">地址</dt><dd class="col-sm-9">{{ $order->shipping_address }}</dd>
            <dt class="col-sm-3">備註</dt><dd class="col-sm-9">{{ $order->note ?: '—' }}</dd>
            <dt class="col-sm-3">下單時間</dt><dd class="col-sm-9">{{ $order->created_at->format('Y-m-d H:i:s') }}</dd>
            <dt class="col-sm-3">付款時間</dt><dd class="col-sm-9">{{ $order->paid_at?->format('Y-m-d H:i:s') ?? '—' }}</dd>
            <dt class="col-sm-3">出貨時間</dt><dd class="col-sm-9">{{ $order->shipped_at?->format('Y-m-d H:i:s') ?? '—' }}</dd>
        </dl>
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
        <tfoot><tr><th colspan="3" class="text-end">總計</th><th class="text-end">NT$ {{ number_format($order->total_amount) }}</th></tr></tfoot>
    </table>
    </div>

    <h5 class="mt-4">付款紀錄（綠界）</h5>
    <div class="table-responsive">
    <table class="table table-sm bg-white small align-middle">
        <thead><tr><th>特店交易編號</th><th>綠界交易編號</th><th class="text-end">金額</th><th>狀態</th><th>回應訊息</th><th>付款時間</th><th></th></tr></thead>
        <tbody>
        @forelse ($order->payments as $payment)
            <tr>
                <td><code>{{ $payment->merchant_trade_no }}</code></td>
                <td>{{ $payment->trade_no ?? '—' }}</td>
                <td class="text-end">{{ number_format($payment->amount) }}</td>
                <td>
                    @include('shop._status-badge', ['status' => $payment->status, 'label' => ['pending' => '等待中', 'paid' => '成功', 'failed' => '失敗'][$payment->status]])
                    @if ($payment->simulate_paid)<span class="badge bg-warning text-dark">模擬付款</span>@endif
                </td>
                <td>{{ $payment->rtn_code ? "[{$payment->rtn_code}] " : '' }}{{ $payment->rtn_msg ?? '—' }}</td>
                <td>{{ $payment->paid_at?->format('m-d H:i') ?? '—' }}</td>
                <td>
                    <form method="POST" action="{{ route('admin.orders.payments.sync', [$order, $payment]) }}">@csrf
                        <button class="btn btn-sm btn-outline-secondary">向綠界查詢</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted">尚無付款紀錄</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>

<div class="col-lg-4">
    <div class="card"><div class="card-body">
        <h5>變更訂單狀態</h5>
        @forelse ($order->nextStatuses() as $status)
            <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="mb-2"
                  @if ($status === 'cancelled') onsubmit="return confirm('確定要取消此訂單？庫存將會歸還。')" @endif>
                @csrf @method('PATCH')
                <input type="hidden" name="status" value="{{ $status }}">
                <button class="btn w-100 {{ $status === 'cancelled' ? 'btn-outline-danger' : 'btn-primary' }}">
                    標記為「{{ \App\Models\Order::STATUS_LABELS[$status] }}」
                </button>
            </form>
        @empty
            <p class="text-muted small mb-0">此訂單已無可變更的狀態</p>
        @endforelse
    </div></div>
</div>
</div>
@endsection
