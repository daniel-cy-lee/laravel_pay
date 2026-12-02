<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Services\OrderNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShopController extends Controller
{
    public function index()
    {
        $products = Product::where('is_active', true)->orderBy('id')->get();

        return view('shop.index', compact('products'));
    }

    public function cart(Request $request)
    {
        [$items, $total] = $this->cartItems($request);

        return view('shop.cart', compact('items', 'total'));
    }

    public function addToCart(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);
        $qty = max(1, (int) $request->input('quantity', 1));

        $cart = $request->session()->get('cart', []);
        $cart[$product->id] = min(($cart[$product->id] ?? 0) + $qty, $product->stock);
        $request->session()->put('cart', array_filter($cart));

        return back()->with('success', "已將「{$product->name}」加入購物車");
    }

    public function updateCart(Request $request)
    {
        $cart = [];
        foreach ((array) $request->input('quantities', []) as $id => $qty) {
            if ((int) $qty > 0) {
                $cart[(int) $id] = (int) $qty;
            }
        }
        $request->session()->put('cart', $cart);

        return redirect()->route('cart')->with('success', '購物車已更新');
    }

    public function checkout(Request $request)
    {
        [$items, $total] = $this->cartItems($request);
        if ($items->isEmpty()) {
            return redirect()->route('shop')->with('error', '購物車是空的');
        }

        return view('shop.checkout', compact('items', 'total'));
    }

    public function placeOrder(Request $request, OrderNotifier $notifier)
    {
        $data = $request->validate([
            'customer_name'    => 'required|string|max:50',
            'customer_phone'   => 'required|string|max:30',
            'customer_email'   => 'required|email|max:100',
            'shipping_address' => 'required|string|max:200',
            'note'             => 'nullable|string|max:500',
        ]);

        $cart = $request->session()->get('cart', []);
        if (empty($cart)) {
            return redirect()->route('shop')->with('error', '購物車是空的');
        }

        $order = DB::transaction(function () use ($cart, $data) {
            $products = Product::whereIn('id', array_keys($cart))->lockForUpdate()->get()->keyBy('id');
            $lines = [];
            $total = 0;

            foreach ($cart as $productId => $qty) {
                $product = $products->get($productId);
                if (! $product || ! $product->is_active) {
                    throw ValidationException::withMessages(['cart' => '購物車中有商品已下架，請重新確認']);
                }
                if ($product->stock < $qty) {
                    throw ValidationException::withMessages(['cart' => "「{$product->name}」庫存不足（剩 {$product->stock}）"]);
                }

                $product->decrement('stock', $qty); // 下單即保留庫存，取消時歸還
                $subtotal = $product->price * $qty;
                $total += $subtotal;
                $lines[] = [
                    'product_id'   => $product->id,
                    'product_name' => $product->name,
                    'unit_price'   => $product->price,
                    'quantity'     => $qty,
                    'subtotal'     => $subtotal,
                ];
            }

            $order = Order::create($data + ['total_amount' => $total]);
            $order->items()->createMany($lines);

            return $order;
        });

        $request->session()->forget('cart');
        $notifier->placed($order);

        return redirect()->route('orders.show', $order)->with('success', '訂單已成立，請完成付款');
    }

    private function cartItems(Request $request): array
    {
        $cart = $request->session()->get('cart', []);
        $products = Product::whereIn('id', array_keys($cart))->get()->keyBy('id');

        $items = collect($cart)
            ->filter(fn ($qty, $id) => $products->has($id))
            ->map(fn ($qty, $id) => (object) [
                'product'  => $products[$id],
                'quantity' => $qty,
                'subtotal' => $products[$id]->price * $qty,
            ])->values();

        return [$items, $items->sum('subtotal')];
    }
}
