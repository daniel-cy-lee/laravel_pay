@extends('layouts.app')
@section('title', '結帳')
@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card"><div class="card-body">
            <h4 class="mb-3">收件資訊</h4>
            <form method="POST" action="{{ route('checkout.store') }}">@csrf
                @foreach ([
                    'customer_name' => ['姓名', 'text'],
                    'customer_phone' => ['電話', 'tel'],
                    'customer_email' => ['Email', 'email'],
                    'shipping_address' => ['收件地址', 'text'],
                ] as $field => [$label, $type])
                    <div class="mb-3">
                        <label class="form-label">{{ $label }}</label>
                        <input type="{{ $type }}" name="{{ $field }}" value="{{ old($field) }}" class="form-control @error($field) is-invalid @enderror" required>
                    </div>
                @endforeach
                <div class="mb-3">
                    <label class="form-label">備註</label>
                    <textarea name="note" class="form-control" rows="2">{{ old('note') }}</textarea>
                </div>
                <p class="small text-muted">付款方式：信用卡（綠界 ECPay）</p>
                <button class="btn btn-primary w-100">確認下單</button>
            </form>
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card"><div class="card-body">
            <h5>訂單摘要</h5>
            <ul class="list-group list-group-flush">
                @foreach ($items as $item)
                    <li class="list-group-item d-flex justify-content-between">
                        <span>{{ $item->product->name }} × {{ $item->quantity }}</span>
                        <span>{{ number_format($item->subtotal) }}</span>
                    </li>
                @endforeach
                <li class="list-group-item d-flex justify-content-between fw-bold">
                    <span>總計</span><span class="text-danger">NT$ {{ number_format($total) }}</span>
                </li>
            </ul>
        </div></div>
    </div>
</div>
@endsection
