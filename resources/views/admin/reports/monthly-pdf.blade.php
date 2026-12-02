@php
    $nt = fn ($n) => number_format($n);
    $maxDaily = max(1, collect($daily)->max('paid'));
@endphp
<!doctype html>
<html lang="zh-Hant">
<head>
<meta charset="utf-8">
<title>月報表 {{ $month }}</title>
<style>
    /* 字型只有一個字重，粗體也對應到同一檔案，否則 dompdf 會退回不含中文的內建字型 */
    @font-face { font-family: 'cjk'; font-weight: normal; src: url('{{ resource_path('fonts/DroidSansFallbackFull.ttf') }}') format('truetype'); }
    @font-face { font-family: 'cjk'; font-weight: bold; src: url('{{ resource_path('fonts/DroidSansFallbackFull.ttf') }}') format('truetype'); }
    @page { margin: 18mm 14mm 16mm; }
    * { font-family: 'cjk', sans-serif; }
    body { font-size: 10pt; color: #222; }
    h1 { font-size: 18pt; margin: 0 0 2mm; }
    h2 { font-size: 12pt; margin: 7mm 0 2mm; padding-bottom: 1mm; border-bottom: 1.5px solid #333; }
    .muted { color: #777; font-size: 8.5pt; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 1.4mm 2mm; border-bottom: 0.5px solid #ddd; text-align: left; }
    th { background: #f2f2f2; font-size: 9pt; }
    .r { text-align: right; }
    .kpi td { border: 0.5px solid #ccc; width: 25%; padding: 3mm; vertical-align: top; }
    .kpi .label { color: #666; font-size: 8.5pt; }
    .kpi .value { font-size: 14pt; margin-top: 1mm; }
    .neg { color: #c0392b; }
    .bar { height: 2.6mm; background: #3b7dd8; }
    .total td { font-weight: bold; border-top: 1px solid #333; }
    .small td, .small th { font-size: 8.5pt; padding: 1mm 1.5mm; }
    footer { position: fixed; bottom: -10mm; left: 0; right: 0; text-align: center; font-size: 8pt; color: #999; }
    .pagenum:after { content: counter(page); }
</style>
</head>
<body>
<footer>{{ config('app.name') }} · {{ $month }} 月報表 · 第 <span class="pagenum"></span> 頁</footer>

<h1>{{ config('app.name') }} 月報表</h1>
<div class="muted">
    期間：{{ $start->format('Y-m-d') }} ～ {{ $end->format('Y-m-d') }}（{{ config('app.timezone') }}）
    · 產生時間：{{ $generatedAt->format('Y-m-d H:i') }}
</div>

<h2>摘要</h2>
<table class="kpi">
    <tr>
        <td><div class="label">收款（{{ $summary['paid_count'] }} 筆）</div><div class="value">NT$ {{ $nt($summary['paid_total']) }}</div></td>
        <td><div class="label">退款（{{ $summary['refund_count'] }} 筆）</div><div class="value {{ $summary['refund_total'] ? 'neg' : '' }}">NT$ {{ $nt($summary['refund_total']) }}</div></td>
        <td><div class="label">淨收款</div><div class="value">NT$ {{ $nt($summary['net_total']) }}</div></td>
        <td><div class="label">平均客單價</div><div class="value">NT$ {{ $nt($summary['avg_order']) }}</div></td>
    </tr>
    <tr>
        <td><div class="label">當月新訂單</div><div class="value">{{ $summary['orders'] }} 筆</div></td>
        <td colspan="3"><div class="label">新訂單金額（含未付款、已取消）</div><div class="value">NT$ {{ $nt($summary['orders_amount']) }}</div></td>
    </tr>
</table>
@if ($summary['mock_refunds'])
    <p class="muted">註：本月退款中有 {{ $summary['mock_refunds'] }} 筆為「模擬退款」（僅更新系統資料，未經綠界退刷），請與綠界對帳。</p>
@endif

<h2>當月新訂單狀態</h2>
<table>
    <thead><tr><th>狀態</th><th class="r">筆數</th><th class="r">金額</th></tr></thead>
    <tbody>
    @foreach ($byStatus as $row)
        <tr><td>{{ $row['label'] }}</td><td class="r">{{ $row['count'] }}</td><td class="r">{{ $nt($row['amount']) }}</td></tr>
    @endforeach
        <tr class="total"><td>合計</td><td class="r">{{ $summary['orders'] }}</td><td class="r">{{ $nt($summary['orders_amount']) }}</td></tr>
    </tbody>
</table>

<h2>商品銷售排行（當月付款成功訂單）</h2>
@if (empty($topProducts))
    <p class="muted">本月無付款成功的訂單</p>
@else
<table>
    <thead><tr><th style="width:8mm">#</th><th>商品</th><th class="r">數量</th><th class="r">金額</th></tr></thead>
    <tbody>
    @foreach ($topProducts as $i => $p)
        <tr><td>{{ $i + 1 }}</td><td>{{ $p['name'] }}</td><td class="r">{{ $p['quantity'] }}</td><td class="r">{{ $nt($p['amount']) }}</td></tr>
    @endforeach
    </tbody>
</table>
@endif

<h2>每日明細</h2>
@php($activeDays = collect($daily)->filter(fn ($d) => $d['orders'] || $d['paid'] || $d['refund']))
@if ($activeDays->isEmpty())
    <p class="muted">本月無交易</p>
@else
<p class="muted">僅列出有交易的日期（共 {{ $activeDays->count() }} 天）</p>
<table class="small">
    <thead><tr><th>日期</th><th class="r">新訂單</th><th class="r">收款</th><th style="width:45mm"></th><th class="r">退款</th><th class="r">淨收款</th></tr></thead>
    <tbody>
    @foreach ($activeDays as $date => $d)
        <tr>
            <td>{{ \Illuminate\Support\Carbon::parse($date)->format('m-d') }}</td>
            <td class="r">{{ $d['orders'] ?: '' }}</td>
            <td class="r">{{ $d['paid'] ? $nt($d['paid']) : '' }}</td>
            <td>@if ($d['paid'])<div class="bar" style="width: {{ round($d['paid'] / $maxDaily * 100) }}%"></div>@endif</td>
            <td class="r neg">{{ $d['refund'] ? $nt($d['refund']) : '' }}</td>
            <td class="r">{{ ($d['paid'] || $d['refund']) ? $nt($d['net']) : '' }}</td>
        </tr>
    @endforeach
        <tr class="total">
            <td>合計</td><td class="r">{{ $summary['orders'] }}</td><td class="r">{{ $nt($summary['paid_total']) }}</td><td></td>
            <td class="r">{{ $nt($summary['refund_total']) }}</td><td class="r">{{ $nt($summary['net_total']) }}</td>
        </tr>
    </tbody>
</table>
@endif

@if ($refunds->isNotEmpty())
<h2>退款明細</h2>
<table class="small">
    <thead><tr><th>時間</th><th>訂單編號</th><th class="r">金額</th><th>原因</th><th></th></tr></thead>
    <tbody>
    @foreach ($refunds as $r)
        <tr>
            <td>{{ $r->created_at->format('m-d H:i') }}</td><td>{{ $r->order->order_no }}</td>
            <td class="r">{{ $nt($r->amount) }}</td><td>{{ $r->reason ?: '—' }}</td><td>{{ $r->is_mock ? '模擬' : '' }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
@endif

<h2>當月訂單明細（{{ $orders->count() }} 筆）</h2>
@if ($orders->isEmpty())
    <p class="muted">本月無訂單</p>
@else
<table class="small">
    <thead><tr><th>下單時間</th><th>訂單編號</th><th>顧客</th><th class="r">金額</th><th>狀態</th><th>付款時間</th></tr></thead>
    <tbody>
    @foreach ($orders as $o)
        <tr>
            <td>{{ $o->created_at->format('m-d H:i') }}</td><td>{{ $o->order_no }}</td><td>{{ $o->customer_name }}</td>
            <td class="r">{{ $nt($o->total_amount) }}</td><td>{{ $o->status_label }}</td><td>{{ $o->paid_at?->format('m-d H:i') ?? '—' }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
@endif
</body>
</html>
