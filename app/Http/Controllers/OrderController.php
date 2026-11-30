<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\EcpayService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function lookup(Request $request)
    {
        if (! $request->filled('order_no')) {
            return view('shop.lookup');
        }

        $order = Order::where('order_no', $request->input('order_no'))
            ->where('customer_email', $request->input('customer_email'))
            ->first();

        if (! $order) {
            return back()->withInput()->with('error', '查無此訂單，請確認訂單編號與 Email');
        }

        return redirect()->route('orders.show', $order);
    }

    public function show(Order $order)
    {
        $order->load('items', 'payments');

        return view('shop.order', compact('order'));
    }

    /** 產生綠界付款表單並自動送出 */
    public function pay(Order $order, EcpayService $ecpay)
    {
        if (! $order->isPayable()) {
            return redirect()->route('orders.show', $order)->with('error', '此訂單目前無法付款');
        }

        $checkout = $ecpay->createCheckout($order->load('items'));

        return view('shop.redirect-to-ecpay', $checkout);
    }
}
