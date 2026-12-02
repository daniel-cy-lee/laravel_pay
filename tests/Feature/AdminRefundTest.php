<?php

namespace Tests\Feature;

use App\Mail\OrderRefunded;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\EcpayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminRefundTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::forceCreate(['name' => '管理員', 'email' => 'admin@shop.test', 'password' => 'x', 'is_admin' => true]);
        $this->product = Product::create(['name' => '測試商品', 'price' => 500, 'stock' => 10]);
    }

    /** 下單 2 件（NT$1000）並以綠界 notify 付款成功 */
    private function paidOrder(): array
    {
        $this->post(route('cart.add', $this->product), ['quantity' => 2]);
        $this->post(route('checkout.store'), [
            'customer_name' => '王小明', 'customer_phone' => '0912345678',
            'customer_email' => 'buyer@example.com', 'shipping_address' => '台北市',
        ]);
        $order = Order::latest('id')->firstOrFail();
        $this->post(route('orders.pay', $order));
        $payment = $order->payments()->firstOrFail();

        $data = [
            'MerchantID' => config('ecpay.merchant_id'), 'MerchantTradeNo' => $payment->merchant_trade_no,
            'RtnCode' => '1', 'RtnMsg' => '交易成功', 'TradeNo' => '2611301234567890',
            'TradeAmt' => (string) $payment->amount, 'PaymentDate' => '2026/11/30 12:00:00',
            'PaymentType' => 'Credit_CreditCard', 'SimulatePaid' => '0',
        ];
        $data['CheckMacValue'] = app(EcpayService::class)->checkMacValue($data);
        $this->post(route('ecpay.notify'), $data)->assertSee('1|OK');

        return [$order->fresh(), $payment->fresh()];
    }

    private function refund(Order $order, Payment $payment, $amount, ?string $reason = null)
    {
        return $this->actingAs($this->admin)
            ->from(route('admin.orders.show', $order))
            ->post(route('admin.orders.payments.refund', [$order, $payment]), ['amount' => $amount, 'reason' => $reason]);
    }

    public function test_full_refund_of_unshipped_order_marks_refunded_and_restocks(): void
    {
        [$order, $payment] = $this->paidOrder();
        $this->assertSame(8, $this->product->fresh()->stock);
        Mail::fake();

        $this->refund($order, $payment, 1000, '顧客取消')
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('success');

        $payment->refresh();
        $this->assertSame(Payment::STATUS_REFUNDED, $payment->status);
        $this->assertSame(1000, $payment->refunded_amount);
        $this->assertSame(Order::STATUS_REFUNDED, $order->fresh()->status);
        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertSame([], $order->fresh()->nextStatuses());

        $refund = $payment->refunds()->sole();
        $this->assertSame(1000, $refund->amount);
        $this->assertSame('顧客取消', $refund->reason);
        $this->assertTrue($refund->is_mock);
        $this->assertSame($this->admin->id, $refund->admin_id);

        Mail::assertSent(OrderRefunded::class, fn ($m) => $m->hasTo('buyer@example.com') && $m->refund->is($refund));
    }

    public function test_partial_refunds_until_fully_refunded(): void
    {
        [$order, $payment] = $this->paidOrder();

        $this->refund($order, $payment, 300);
        $payment->refresh();
        $this->assertSame(Payment::STATUS_PAID, $payment->status);
        $this->assertSame(300, $payment->refunded_amount);
        $this->assertSame(700, $payment->refundableAmount());
        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);

        $this->refund($order, $payment, 700);
        $this->assertSame(Payment::STATUS_REFUNDED, $payment->fresh()->status);
        $this->assertSame(Order::STATUS_REFUNDED, $order->fresh()->status);
        $this->assertSame(2, $payment->refunds()->count());
    }

    public function test_cannot_over_refund_or_refund_invalid_amounts(): void
    {
        [$order, $payment] = $this->paidOrder();

        $this->refund($order, $payment, 1001)->assertSessionHasErrors('amount');
        $this->refund($order, $payment, 0)->assertSessionHasErrors('amount');
        $this->refund($order, $payment, 'abc')->assertSessionHasErrors('amount');

        $this->refund($order, $payment, 1000);
        $this->refund($order, $payment, 1)->assertSessionHasErrors('amount');

        $this->assertSame(1000, $payment->fresh()->refunded_amount);
        $this->assertSame(1, $payment->refunds()->count());
    }

    public function test_unpaid_payment_cannot_be_refunded(): void
    {
        $this->post(route('cart.add', $this->product), ['quantity' => 1]);
        $this->post(route('checkout.store'), [
            'customer_name' => 'a', 'customer_phone' => '1', 'customer_email' => 'a@a.com', 'shipping_address' => 'x',
        ]);
        $order = Order::firstOrFail();
        $this->post(route('orders.pay', $order));
        $payment = $order->payments()->firstOrFail();

        $this->refund($order, $payment, 500)->assertSessionHasErrors('amount');
        $this->assertSame(0, $payment->refunds()->count());
    }

    public function test_shipped_order_refund_does_not_restock(): void
    {
        [$order, $payment] = $this->paidOrder();
        $this->actingAs($this->admin)->patch(route('admin.orders.status', $order), ['status' => 'shipped']);

        $this->refund($order, $payment, 1000);

        $this->assertSame(Order::STATUS_REFUNDED, $order->fresh()->status);
        $this->assertSame(8, $this->product->fresh()->stock);
    }

    public function test_cancelled_paid_order_refund_does_not_restock_twice(): void
    {
        [$order, $payment] = $this->paidOrder();
        $this->actingAs($this->admin)->patch(route('admin.orders.status', $order), ['status' => 'cancelled']);
        $this->assertSame(10, $this->product->fresh()->stock);

        $this->refund($order, $payment, 1000);

        $this->assertSame(Order::STATUS_REFUNDED, $order->fresh()->status);
        $this->assertSame(10, $this->product->fresh()->stock);
    }

    public function test_payment_must_belong_to_order_and_requires_admin(): void
    {
        [$order, $payment] = $this->paidOrder();
        [$other] = $this->paidOrder();

        $this->refund($other, $payment, 100)->assertNotFound();

        $user = User::forceCreate(['name' => 'u', 'email' => 'u@u.com', 'password' => 'x', 'is_admin' => false]);
        $this->actingAs($user)->post(route('admin.orders.payments.refund', [$order, $payment]), ['amount' => 100])->assertForbidden();

        $this->assertSame(0, $payment->refunds()->count());
    }

    public function test_ecpay_retry_after_refund_does_not_revert_payment(): void
    {
        [$order, $payment] = $this->paidOrder();
        $this->refund($order, $payment, 1000);

        $data = [
            'MerchantID' => config('ecpay.merchant_id'), 'MerchantTradeNo' => $payment->merchant_trade_no,
            'RtnCode' => '1', 'RtnMsg' => '交易成功', 'TradeNo' => '2611301234567890',
            'TradeAmt' => '1000', 'PaymentDate' => '2026/11/30 12:00:00',
            'PaymentType' => 'Credit_CreditCard', 'SimulatePaid' => '0',
        ];
        $data['CheckMacValue'] = app(EcpayService::class)->checkMacValue($data);
        $this->post(route('ecpay.notify'), $data)->assertSee('1|OK');

        $this->assertSame(Payment::STATUS_REFUNDED, $payment->fresh()->status);
        $this->assertSame(Order::STATUS_REFUNDED, $order->fresh()->status);
    }

    public function test_admin_page_shows_refund_form_and_history(): void
    {
        [$order, $payment] = $this->paidOrder();

        $this->actingAs($this->admin)->get(route('admin.orders.show', $order))
            ->assertSee('可退')->assertSee(route('admin.orders.payments.refund', [$order, $payment]), false);

        $this->refund($order, $payment, 400, '瑕疵品');

        $this->actingAs($this->admin)->get(route('admin.orders.show', $order))
            ->assertSee('退款紀錄')->assertSee('瑕疵品')->assertSee('模擬退款')->assertSee('管理員');
        $this->get(route('orders.show', $order))->assertSee('已退款 NT$ 400');
    }
}
