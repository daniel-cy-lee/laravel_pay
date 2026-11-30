<!doctype html>
<html lang="zh-Hant">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', '商店') - {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand navbar-dark {{ request()->is('admin*') ? 'bg-dark' : 'bg-primary' }} mb-4">
    <div class="container">
        @if (request()->is('admin*'))
            <a class="navbar-brand" href="{{ route('admin.orders.index') }}">訂單管理後台</a>
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="{{ route('admin.orders.index') }}">訂單</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('admin.products.index') }}">商品</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('shop') }}" target="_blank">前台</a></li>
            </ul>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="btn btn-sm btn-outline-light">登出 {{ auth()->user()?->name }}</button>
            </form>
        @else
            <a class="navbar-brand" href="{{ route('shop') }}">{{ config('app.name') }}</a>
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="{{ route('orders.lookup') }}">查詢訂單</a></li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('cart') }}">購物車
                        <span class="badge bg-light text-primary">{{ array_sum(session('cart', [])) }}</span></a>
                </li>
            </ul>
        @endif
    </div>
</nav>

<main class="container pb-5">
    @foreach (['success', 'error'] as $type)
        @if (session($type))
            <div class="alert alert-{{ $type === 'success' ? 'success' : 'danger' }}">{{ session($type) }}</div>
        @endif
    @endforeach
    @if ($errors->any())
        <div class="alert alert-danger mb-3"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    @yield('content')
</main>
</body>
</html>
