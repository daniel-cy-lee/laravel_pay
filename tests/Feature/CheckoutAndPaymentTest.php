<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\EcpayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutAndPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function placeOrder(): Order
    {
        $product = Product::create(['name' => '測試商品', 'price' => 500, 'stock' => 10]);

        $this->post(route('cart.add', $product), ['quantity' => 2]);
        $this->post(route('checkout.store'), [
            'customer_name' => '王小明', 'customer_phone' => '0912345678',
            'customer_email' => 'test@example.com', 'shipping_address' => '台北市信義區',
        ])->assertRedirect();

        return Order::firstOrFail();
    }

    private function ecpayCallback(Payment $payment, array $overrides = []): array
    {
        $data = array_merge([
            'MerchantID' => config('ecpay.merchant_id'), 'MerchantTradeNo' => $payment->merchant_trade_no,
            'StoreID' => '', 'RtnCode' => '1', 'RtnMsg' => '交易成功', 'TradeNo' => '2611301234567890',
            'TradeAmt' => (string) $payment->amount, 'PaymentDate' => '2026/11/30 12:00:00',
            'PaymentType' => 'Credit_CreditCard', 'PaymentTypeChargeFee' => '25',
            'TradeDate' => '2026/11/30 11:59:00', 'SimulatePaid' => '0', 'CustomField1' => $payment->order->order_no,
            'CustomField2' => '', 'CustomField3' => '', 'CustomField4' => '',
        ], $overrides);
        $data['CheckMacValue'] = app(EcpayService::class)->checkMacValue($data);

        return $data;
    }

    public function test_checkout_creates_order_and_reserves_stock(): void
    {
        $order = $this->placeOrder();

        $this->assertSame(1000, $order->total_amount);
        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertSame(8, Product::first()->stock);
    }

    public function test_pay_renders_ecpay_form_with_valid_mac(): void
    {
        $order = $this->placeOrder();

        $response = $this->post(route('orders.pay', $order))->assertOk()
            ->assertSee('payment-stage.ecpay.com.tw/Cashier/AioCheckOut/V5', false);

        $params = $response->viewData('params');
        $this->assertSame('Credit', $params['ChoosePayment']);
        $this->assertSame(1000, $params['TotalAmount']);
        $this->assertTrue(app(EcpayService::class)->verify($params));
        $this->assertLessThanOrEqual(20, strlen($params['MerchantTradeNo']));
    }

    public function test_notify_marks_order_paid_and_is_idempotent(): void
    {
        $order = $this->placeOrder();
        $this->post(route('orders.pay', $order));
        $payment = Payment::firstOrFail();
        $data = $this->ecpayCallback($payment);

        $this->post(route('ecpay.notify'), $data)->assertOk()->assertSeeText('1|OK');
        $this->post(route('ecpay.notify'), $data)->assertOk()->assertSeeText('1|OK');

        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
        $this->assertSame(Payment::STATUS_PAID, $payment->fresh()->status);
        $this->assertSame('2611301234567890', $payment->fresh()->trade_no);
    }

    public function test_simulated_payment_is_accepted_on_stage(): void
    {
        $order = $this->placeOrder();
        $this->post(route('orders.pay', $order));
        $payment = Payment::firstOrFail();

        $this->post(route('ecpay.notify'), $this->ecpayCallback($payment, ['SimulatePaid' => '1']))
            ->assertOk()->assertSeeText('1|OK');

        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
        $this->assertTrue($payment->fresh()->simulate_paid);
    }

    public function test_simulated_payment_is_ignored_in_production(): void
    {
        config(['ecpay.stage' => false]);
        $this->app->forgetInstance(EcpayService::class);

        $order = $this->placeOrder();
        $this->post(route('orders.pay', $order));
        $payment = Payment::firstOrFail();

        // 仍回 1|OK，避免綠界重送
        $this->post(route('ecpay.notify'), $this->ecpayCallback($payment, ['SimulatePaid' => '1']))
            ->assertOk()->assertSeeText('1|OK');

        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
        $this->assertSame(Payment::STATUS_PENDING, $payment->fresh()->status);
    }

    public function test_notify_rejects_bad_mac(): void
    {
        $order = $this->placeOrder();
        $this->post(route('orders.pay', $order));
        $data = $this->ecpayCallback(Payment::firstOrFail());
        $data['TradeAmt'] = '1'; // 竄改內容

        $this->post(route('ecpay.notify'), $data)->assertStatus(400);
        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
    }

    public function test_amount_mismatch_is_not_treated_as_paid(): void
    {
        $order = $this->placeOrder();
        $this->post(route('orders.pay', $order));
        $data = $this->ecpayCallback(Payment::firstOrFail(), ['TradeAmt' => '1']);

        $this->post(route('ecpay.notify'), $data)->assertOk();
        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
        $this->assertSame(Payment::STATUS_FAILED, Payment::first()->status);
    }

    public function test_failed_payment_then_retry_with_new_trade_no(): void
    {
        $order = $this->placeOrder();
        $this->post(route('orders.pay', $order));
        $first = Payment::firstOrFail();

        $this->post(route('ecpay.result'), $this->ecpayCallback($first, ['RtnCode' => '10100058', 'RtnMsg' => '付款失敗']))
            ->assertRedirect(route('orders.show', ['order' => $order, 'payment' => 'failed']));

        $this->post(route('orders.pay', $order))->assertOk();
        $this->assertSame(2, $order->payments()->count());
        $this->assertNotSame($first->merchant_trade_no, $order->payments()->first()->merchant_trade_no);
    }

    public function test_admin_can_ship_and_cancel_restores_stock(): void
    {
        $admin = User::forceCreate(['name' => 'a', 'email' => 'a@a.com', 'password' => 'x', 'is_admin' => true]);
        $order = $this->placeOrder();

        $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk()->assertSee($order->order_no);
        $this->actingAs($admin)->patch(route('admin.orders.status', $order), ['status' => 'shipped'])
            ->assertSessionHasErrors('status'); // 未付款不可出貨

        $this->actingAs($admin)->patch(route('admin.orders.status', $order), ['status' => 'cancelled']);
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertSame(10, Product::first()->stock);
    }

    public function test_non_admin_cannot_access_admin(): void
    {
        $this->get(route('admin.orders.index'))->assertRedirect(route('login'));
        $user = User::forceCreate(['name' => 'u', 'email' => 'u@u.com', 'password' => 'x']);
        $this->actingAs($user)->get(route('admin.orders.index'))->assertForbidden();
    }
}
