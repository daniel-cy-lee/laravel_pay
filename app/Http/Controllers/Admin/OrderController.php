<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Services\EcpayService;
use App\Services\OrderNotifier;
use App\Services\RefundService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::query()
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->keyword, function ($q, $k) {
                // PostgreSQL 的 like 區分大小寫，SQLite / MySQL 不區分
                $like = $q->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
                $q->where(fn ($q) => $q->where('order_no', $like, "%{$k}%")
                    ->orWhere('customer_name', $like, "%{$k}%")
                    ->orWhere('customer_phone', $like, "%{$k}%")
                    ->orWhere('customer_email', $like, "%{$k}%"));
            })
            ->when($request->date_from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->date_to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->withCount('items')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $stats = Order::selectRaw('status, count(*) as cnt, sum(total_amount) as amount')
            ->groupBy('status')->get()->keyBy('status');

        return view('admin.orders.index', compact('orders', 'stats'));
    }

    public function show(Order $order)
    {
        $order->load('items', 'payments.refunds.admin');

        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order, OrderNotifier $notifier)
    {
        $request->validate(['status' => ['required', Rule::in($order->nextStatuses())]]);

        DB::transaction(function () use ($request, $order) {
            $status = $request->status;
            $attrs = ['status' => $status];

            if ($status === Order::STATUS_SHIPPED) {
                $attrs['shipped_at'] = now();
            }

            if ($status === Order::STATUS_CANCELLED) {
                // 歸還庫存
                foreach ($order->items as $item) {
                    Product::whereKey($item->product_id)->increment('stock', $item->quantity);
                }
            }

            $order->update($attrs);
        });

        match ($order->status) {
            Order::STATUS_SHIPPED   => $notifier->shipped($order),
            Order::STATUS_CANCELLED => $notifier->cancelled($order),
            default                 => null,
        };

        $msg = '訂單狀態已更新為「' . $order->status_label . '」';
        if ($order->status === Order::STATUS_CANCELLED && $order->paid_at) {
            $msg .= '。此訂單已刷卡，請記得於下方「退款」辦理退款';
        }

        return back()->with('success', $msg);
    }

    /** 模擬退款：只更新 DB，尚未串接綠界 */
    public function refund(Request $request, Order $order, Payment $payment, RefundService $refunds)
    {
        abort_unless($payment->order_id === $order->id, 404);

        $data = $request->validate([
            'amount' => 'required|integer|min:1',
            'reason' => 'nullable|string|max:200',
        ]);

        $refund = $refunds->refund($payment, (int) $data['amount'], $data['reason'] ?? null, $request->user());

        return back()->with('success', '已退款 NT$ ' . number_format($refund->amount) . '（模擬退款，未呼叫綠界）');
    }

    /** 主動向綠界查詢付款狀態 */
    public function syncPayment(Order $order, Payment $payment, EcpayService $ecpay)
    {
        abort_unless($payment->order_id === $order->id, 404);

        try {
            $payment = $ecpay->syncPayment($payment);
        } catch (\Throwable $e) {
            return back()->with('error', '查詢失敗：' . $e->getMessage());
        }

        return back()->with('success', "查詢完成，付款狀態：{$payment->status}（{$payment->rtn_msg}）");
    }
}
