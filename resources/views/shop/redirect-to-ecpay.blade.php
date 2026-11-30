<!doctype html>
<html lang="zh-Hant">
<head><meta charset="utf-8"><title>前往綠界付款…</title></head>
<body style="font-family:sans-serif;text-align:center;padding-top:80px">
<p>正在導向綠界付款頁面，請稍候…</p>
<form id="ecpay" method="POST" action="{{ $action }}">
    @foreach ($params as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach
    <noscript><button type="submit">前往付款</button></noscript>
</form>
<script>document.getElementById('ecpay').submit();</script>
</body>
</html>
