<?php

namespace App\Reports;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

/**
 * 後台月報表資料（以 config('app.timezone') 的月份為區間）。
 *
 * - 訂單數：當月「下單」的訂單，依目前狀態分類
 * - 收款：當月「付款成功」的付款（含之後被退款者），以 paid_at 認列
 * - 退款：當月「辦理」的退款，以退款建立時間認列
 * - 淨收款 = 收款 - 退款
 */
class MonthlyReport
{
    public readonly CarbonImmutable $start;
    public readonly CarbonImmutable $end;

    public function __construct(string $month)
    {
        $this->start = CarbonImmutable::createFromFormat('!Y-m', $month, config('app.timezone'))->startOfMonth();
        $this->end = $this->start->endOfMonth();
    }

    public function data(): array
    {
        $orders = Order::whereBetween('created_at', [$this->start, $this->end])->orderBy('id')->get();

        $payments = Payment::with('order.items')
            ->whereIn('status', [Payment::STATUS_PAID, Payment::STATUS_REFUNDED])
            ->whereBetween('paid_at', [$this->start, $this->end])
            ->get();

        $refunds = Refund::with('order')->whereBetween('created_at', [$this->start, $this->end])->orderBy('id')->get();

        $paidTotal = (int) $payments->sum('amount');
        $refundTotal = (int) $refunds->sum('amount');

        return [
            'month'       => $this->start->format('Y-m'),
            'start'       => $this->start,
            'end'         => $this->end,
            'generatedAt' => now(),
            'summary'     => [
                'orders'        => $orders->count(),
                'orders_amount' => (int) $orders->sum('total_amount'),
                'paid_count'    => $payments->count(),
                'paid_total'    => $paidTotal,
                'refund_count'  => $refunds->count(),
                'refund_total'  => $refundTotal,
                'mock_refunds'  => $refunds->where('is_mock', true)->count(),
                'net_total'     => $paidTotal - $refundTotal,
                'avg_order'     => $payments->count() ? (int) round($paidTotal / $payments->count()) : 0,
            ],
            'byStatus'    => $this->byStatus($orders),
            'daily'       => $this->daily($orders, $payments, $refunds),
            'topProducts' => $this->topProducts($payments),
            'orders'      => $orders,
            'refunds'     => $refunds,
        ];
    }

    private function byStatus(Collection $orders): array
    {
        return collect(Order::STATUS_LABELS)->map(fn ($label, $status) => [
            'label'  => $label,
            'count'  => $orders->where('status', $status)->count(),
            'amount' => (int) $orders->where('status', $status)->sum('total_amount'),
        ])->all();
    }

    private function daily(Collection $orders, Collection $payments, Collection $refunds): array
    {
        $key = fn ($date) => $date->timezone(config('app.timezone'))->format('Y-m-d');
        $ordersByDay = $orders->groupBy(fn ($o) => $key($o->created_at));
        $paidByDay = $payments->groupBy(fn ($p) => $key($p->paid_at));
        $refundsByDay = $refunds->groupBy(fn ($r) => $key($r->created_at));

        $rows = [];
        foreach (CarbonPeriod::create($this->start, '1 day', $this->end->startOfDay()) as $day) {
            $d = $day->format('Y-m-d');
            $paid = (int) ($paidByDay[$d] ?? collect())->sum('amount');
            $refund = (int) ($refundsByDay[$d] ?? collect())->sum('amount');
            $rows[$d] = [
                'orders' => ($ordersByDay[$d] ?? collect())->count(),
                'paid'   => $paid,
                'refund' => $refund,
                'net'    => $paid - $refund,
            ];
        }

        return $rows;
    }

    /** 當月付款成功之訂單的商品銷售排行（依金額） */
    private function topProducts(Collection $payments, int $limit = 10): array
    {
        return $payments->pluck('order')->unique('id')
            ->flatMap->items
            ->groupBy('product_name')
            ->map(fn ($items, $name) => [
                'name'     => $name,
                'quantity' => (int) $items->sum('quantity'),
                'amount'   => (int) $items->sum('subtotal'),
            ])
            ->sortByDesc('amount')->take($limit)->values()->all();
    }
}
