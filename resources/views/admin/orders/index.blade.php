@extends('layouts.app')
@section('title', '訂單管理')
@section('content')
<div class="row g-3 mb-4">
    @foreach (\App\Models\Order::STATUS_LABELS as $key => $label)
        <div class="col">
            <a href="{{ route('admin.orders.index', ['status' => $key]) }}" class="text-decoration-none">
            <div class="card text-center {{ request('status') === $key ? 'border-primary' : '' }}"><div class="card-body py-2">
                <div class="small text-muted">{{ $label }}</div>
                <div class="fs-4 fw-bold text-body">{{ $stats[$key]->cnt ?? 0 }}</div>
                <div class="small text-muted">NT$ {{ number_format($stats[$key]->amount ?? 0) }}</div>
            </div></div></a>
        </div>
    @endforeach
</div>

<form method="GET" action="{{ route('admin.reports.monthly') }}" class="d-flex justify-content-end align-items-center gap-2 mb-3">
    <label class="small text-muted" for="report-month">月報表</label>
    <input type="month" id="report-month" name="month" value="{{ now()->format('Y-m') }}" max="{{ now()->format('Y-m') }}" class="form-control form-control-sm" style="width:auto" required>
    <button class="btn btn-sm btn-outline-dark">下載 PDF</button>
</form>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-3"><input name="keyword" value="{{ request('keyword') }}" class="form-control" placeholder="訂單編號／姓名／電話／Email"></div>
    <div class="col-md-2">
        <select name="status" class="form-select">
            <option value="">全部狀態</option>
            @foreach (\App\Models\Order::STATUS_LABELS as $key => $label)
                <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2"><input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control"></div>
    <div class="col-md-2"><input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control"></div>
    <div class="col-md-3 d-flex gap-2">
        <button class="btn btn-primary">搜尋</button>
        <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary">清除</a>
    </div>
</form>

<div class="table-responsive">
<table class="table table-hover bg-white align-middle">
    <thead><tr><th>訂單編號</th><th>顧客</th><th>電話</th><th class="text-end">品項</th><th class="text-end">金額</th><th>狀態</th><th>下單時間</th><th></th></tr></thead>
    <tbody>
    @forelse ($orders as $order)
        <tr>
            <td><code>{{ $order->order_no }}</code></td>
            <td>{{ $order->customer_name }}</td>
            <td>{{ $order->customer_phone }}</td>
            <td class="text-end">{{ $order->items_count }}</td>
            <td class="text-end">{{ number_format($order->total_amount) }}</td>
            <td>@include('shop._status-badge', ['status' => $order->status, 'label' => $order->status_label])</td>
            <td>{{ $order->created_at->format('Y-m-d H:i') }}</td>
            <td><a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-outline-primary">檢視</a></td>
        </tr>
    @empty
        <tr><td colspan="8" class="text-center text-muted">沒有訂單</td></tr>
    @endforelse
    </tbody>
</table>
</div>
{{ $orders->links('pagination::bootstrap-5') }}
@endsection
