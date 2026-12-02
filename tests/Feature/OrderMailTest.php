<?php

namespace Tests\Feature;

use App\Mail\AdminOrderPaid;
use App\Mail\OrderCancelled;
use App\Mail\OrderPaid;
use App\Mail\OrderPlaced;
use App\Mail\OrderShipped;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\EcpayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderMailTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::forceCreate(['name' => 'a', 'email' => 'admin@shop.test', 'password' => 'x', 'is_admin' => true]);
    }

    private function placeOrder(): Order
    {
        $product = Product::create(['name' => '測試商品', 'price' => 500, 'stock' => 10]);
        $this->post(route('cart.add', $product), ['quantity' => 2]);
        $this->post(route('checkout.store'), [
            'customer_name' => '王小明', 'customer_phone' => '0912345678',
            'customer_email' => 'buyer@example.com', 'shipping_address' => '台北市信義區',
        ])->assertRedirect();

        return Order::firstOrFail();
    }

    private function payment(Order $order): Payment
    {
        $this->post(route('orders.pay', $order))->assertOk();

        return $order->payments()->firstOrFail();
    }

    private function notify(Payment $payment, array $overrides = [])
    {
        $data = array_merge([
            'MerchantID' => config('ecpay.merchant_id'), 'MerchantTradeNo' => $payment->merchant_trade_no,
            'RtnCode' => '1', 'RtnMsg' => '交易成功', 'TradeNo' => '2611301234567890',
            'TradeAmt' => (string) $payment->amount, 'PaymentDate' => '2026/11/30 12:00:00',
            'PaymentType' => 'Credit_CreditCard', 'SimulatePaid' => '0',
        ], $overrides);
        $data['CheckMacValue'] = app(EcpayService::class)->checkMacValue($data);

        return $this->post(route('ecpay.notify'), $data);
    }

    public function test_placing_order_emails_customer(): void
    {
        Mail::fake();
        $order = $this->placeOrder();

        Mail::assertSent(OrderPlaced::class, fn ($m) => $m->hasTo('buyer@example.com') && $m->order->is($order));
        Mail::assertSentCount(1);
    }

    public function test_successful_payment_emails_customer_and_admin_once(): void
    {
        $order = $this->placeOrder();
        $payment = $this->payment($order);
        Mail::fake();

        $this->notify($payment)->assertSee('1|OK');
        $this->notify($payment)->assertSee('1|OK'); // ECPay 重送

        Mail::assertSent(OrderPaid::class, 1);
        Mail::assertSent(OrderPaid::class, fn ($m) => $m->hasTo('buyer@example.com'));
        Mail::assertSent(AdminOrderPaid::class, fn ($m) => $m->hasTo('admin@shop.test'));
        Mail::assertSentCount(2);
    }

    public function test_failed_or_mismatched_payment_sends_no_paid_mail(): void
    {
        $order = $this->placeOrder();
        Mail::fake();

        $this->notify($this->payment($order), ['RtnCode' => '10100058', 'RtnMsg' => '授權失敗']);
        $this->notify($this->payment($order), ['TradeAmt' => '1']);

        Mail::assertNotSent(OrderPaid::class);
        Mail::assertNotSent(AdminOrderPaid::class);
    }

    public function test_admin_ship_and_cancel_email_customer(): void
    {
        $order = $this->placeOrder();
        $this->notify($this->payment($order));
        Mail::fake();

        $this->actingAs($this->admin)->patch(route('admin.orders.status', $order), ['status' => 'shipped']);
        Mail::assertSent(OrderShipped::class, fn ($m) => $m->hasTo('buyer@example.com'));

        $this->placeOrder();
        $this->actingAs($this->admin)->patch(route('admin.orders.status', Order::latest('id')->first()), ['status' => 'cancelled']);
        Mail::assertSent(OrderCancelled::class, 1);
    }

    public function test_mail_failure_does_not_break_ecpay_notify(): void
    {
        $order = $this->placeOrder();
        $payment = $this->payment($order);

        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
        Log::spy();

        $this->notify($payment)->assertOk()->assertSee('1|OK');
        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
        Log::shouldHaveReceived('error')->withArgs(fn ($msg) => $msg === '訂單通知信寄送失敗');
    }

    public function test_mails_render_order_details(): void
    {
        $order = $this->placeOrder();
        $this->notify($this->payment($order));
        $order->refresh();

        foreach ([OrderPlaced::class, OrderPaid::class, OrderShipped::class, OrderCancelled::class, AdminOrderPaid::class] as $cls) {
            $html = (new $cls($order))->render();
            $this->assertStringContainsString($order->order_no, $html, $cls);
            $this->assertStringContainsString('測試商品', $html, $cls);
            $this->assertStringContainsString('1,000', $html, $cls);
        }
    }
}
