@extends('layouts.app')
@section('title', '商品管理')
@section('content')
<div class="d-flex justify-content-between mb-3">
    <h3>商品管理</h3>
    <a href="{{ route('admin.products.create') }}" class="btn btn-primary">新增商品</a>
</div>
<div class="table-responsive">
<table class="table bg-white align-middle">
    <thead><tr><th>#</th><th>名稱</th><th class="text-end">價格</th><th class="text-end">庫存</th><th>上架</th><th></th></tr></thead>
    <tbody>
    @foreach ($products as $product)
        <tr>
            <td>{{ $product->id }}</td>
            <td>{{ $product->name }}</td>
            <td class="text-end">{{ number_format($product->price) }}</td>
            <td class="text-end">{{ $product->stock }}</td>
            <td>{!! $product->is_active ? '<span class="badge bg-success">上架</span>' : '<span class="badge bg-secondary">下架</span>' !!}</td>
            <td class="text-end">
                <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-outline-primary">編輯</a>
                <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="d-inline" onsubmit="return confirm('確定刪除？')">
                    @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">刪除</button>
                </form>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
{{ $products->links('pagination::bootstrap-5') }}
@endsection
