@extends('layouts.app')
@section('title', '後台登入')
@section('content')
<div class="row justify-content-center"><div class="col-md-5">
    <div class="card"><div class="card-body">
        <h4 class="mb-3">後台登入</h4>
        <form method="POST" action="{{ route('login') }}">@csrf
            <div class="mb-3"><label class="form-label">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus></div>
            <div class="mb-3"><label class="form-label">密碼</label>
                <input type="password" name="password" class="form-control" required></div>
            <div class="form-check mb-3"><input type="checkbox" name="remember" class="form-check-input" id="remember">
                <label class="form-check-label" for="remember">記住我</label></div>
            <button class="btn btn-dark w-100">登入</button>
        </form>
    </div></div>
</div></div>
@endsection
