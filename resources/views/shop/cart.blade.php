@extends('layouts.app')
@section('title', '購物車')
@section('content')
<h3 class="mb-3">購物車</h3>
@if ($items->isEmpty())
    <p class="text-muted">購物車是空的，<a href="{{ route('shop') }}">去逛逛</a></p>
@else
<form method="POST" action="{{ route('cart.update') }}">@csrf @method('PUT')
    <div class="table-responsive">
    <table class="table bg-white align-middle">
        <thead><tr><th>商品</th><th class="text-end">單價</th><th style="width:120px">數量</th><th class="text-end">小計</th></tr></thead>
        <tbody>
        @foreach ($items as $item)
            <tr>
                <td>{{ $item->product->name }}</td>
                <td class="text-end">{{ number_format($item->product->price) }}</td>
                <td><input type="number" name="quantities[{{ $item->product->id }}]" value="{{ $item->quantity }}" min="0" max="{{ $item->product->stock }}" class="form-control form-control-sm"></td>
                <td class="text-end">{{ number_format($item->subtotal) }}</td>
            </tr>
        @endforeach
        </tbody>
        <tfoot><tr><th colspan="3" class="text-end">總計</th><th class="text-end text-danger">NT$ {{ number_format($total) }}</th></tr></tfoot>
    </table>
    </div>
    <p class="small text-muted">數量設為 0 即可移除商品</p>
    <div class="d-flex justify-content-between">
        <button class="btn btn-outline-secondary">更新購物車</button>
        <a href="{{ route('checkout') }}" class="btn btn-primary">前往結帳</a>
    </div>
</form>
@endif
@endsection
