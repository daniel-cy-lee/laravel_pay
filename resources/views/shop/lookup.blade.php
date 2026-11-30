@extends('layouts.app')
@section('title', '查詢訂單')
@section('content')
<div class="row justify-content-center"><div class="col-md-6">
    <div class="card"><div class="card-body">
        <h4 class="mb-3">查詢訂單</h4>
        <form method="GET" action="{{ route('orders.lookup') }}">
            <div class="mb-3"><label class="form-label">訂單編號</label>
                <input name="order_no" value="{{ old('order_no') }}" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">訂購 Email</label>
                <input type="email" name="customer_email" value="{{ old('customer_email') }}" class="form-control" required></div>
            <button class="btn btn-primary w-100">查詢</button>
        </form>
    </div></div>
</div></div>
@endsection
