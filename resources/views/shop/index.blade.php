@extends('layouts.app')
@section('title', '商品列表')
@section('content')
<div class="row g-4">
    @forelse ($products as $product)
        <div class="col-sm-6 col-lg-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title">{{ $product->name }}</h5>
                    <p class="card-text text-muted small flex-grow-1">{{ $product->description }}</p>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fs-5 fw-bold text-danger">NT$ {{ number_format($product->price) }}</span>
                        <small class="text-muted">庫存 {{ $product->stock }}</small>
                    </div>
                    @if ($product->stock > 0)
                        <form method="POST" action="{{ route('cart.add', $product) }}" class="d-flex gap-2">@csrf
                            <input type="number" name="quantity" value="1" min="1" max="{{ $product->stock }}" class="form-control" style="width:80px">
                            <button class="btn btn-primary flex-grow-1">加入購物車</button>
                        </form>
                    @else
                        <button class="btn btn-secondary" disabled>已售完</button>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <p class="text-muted">目前沒有商品</p>
    @endforelse
</div>
@endsection
