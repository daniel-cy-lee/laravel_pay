@extends('layouts.app')
@section('title', $product->exists ? '編輯商品' : '新增商品')
@section('content')
<div class="card" style="max-width:640px"><div class="card-body">
    <h4 class="mb-3">{{ $product->exists ? '編輯商品' : '新增商品' }}</h4>
    <form method="POST" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}">
        @csrf @if ($product->exists) @method('PUT') @endif
        <div class="mb-3"><label class="form-label">名稱</label>
            <input name="name" value="{{ old('name', $product->name) }}" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">描述</label>
            <textarea name="description" class="form-control" rows="3">{{ old('description', $product->description) }}</textarea></div>
        <div class="row">
            <div class="col mb-3"><label class="form-label">價格</label>
                <input type="number" name="price" min="1" value="{{ old('price', $product->price) }}" class="form-control" required></div>
            <div class="col mb-3"><label class="form-label">庫存</label>
                <input type="number" name="stock" min="0" value="{{ old('stock', $product->stock ?? 0) }}" class="form-control" required></div>
        </div>
        <div class="form-check mb-3">
            <input type="checkbox" name="is_active" value="1" class="form-check-input" id="is_active" @checked(old('is_active', $product->is_active))>
            <label class="form-check-label" for="is_active">上架</label>
        </div>
        <button class="btn btn-primary">儲存</button>
        <a href="{{ route('admin.products.index') }}" class="btn btn-link">取消</a>
    </form>
</div></div>
@endsection
