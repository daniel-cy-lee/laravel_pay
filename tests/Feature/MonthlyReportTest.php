<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Reports\MonthlyReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MonthlyReportTest extends TestCase
{
    use RefreshDatabase;

    private function order(string $createdAt, int $total, string $status = Order::STATUS_PENDING, array $items = []): Order
    {
        $order = new Order([
            'customer_name' => '王小明', 'customer_phone' => '0912', 'customer_email' => 'a@a.com',
            'shipping_address' => '台北', 'total_amount' => $total, 'status' => $status,
        ]);
        $order->created_at = Carbon::parse($createdAt);
        $order->save();

        foreach ($items ?: [['測試商品', $total, 1]] as [$name, $price, $qty]) {
            $order->items()->create(['product_name' => $name, 'unit_price' => $price, 'quantity' => $qty, 'subtotal' => $price * $qty]);
        }

        return $order;
    }

    private function pay(Order $order, string $paidAt, ?int $amount = null): Payment
    {
        $order->update(['status' => Order::STATUS_PAID, 'paid_at' => $paidAt]);

        return $order->payments()->create([
            'merchant_trade_no' => 'OS' . uniqid(), 'amount' => $amount ?? $order->total_amount,
            'status' => Payment::STATUS_PAID, 'paid_at' => Carbon::parse($paidAt),
        ]);
    }

    private function refund(Payment $payment, int $amount, string $at): void
    {
        $refund = $payment->refunds()->make(['order_id' => $payment->order_id, 'amount' => $amount, 'reason' => '測試', 'is_mock' => true]);
        $refund->created_at = Carbon::parse($at);
        $refund->save();
        $payment->increment('refunded_amount', $amount);
    }

    public function test_summary_daily_and_top_products_for_the_month(): void
    {
        // 11 月下單、12/1 付款 → 收款算 12 月，訂單數算 11 月
        $nov = $this->order('2026-11-30 23:30:00', 500, items: [['帆布托特包', 500, 1]]);
        $this->pay($nov, '2026-12-01 00:10:00');

        $a = $this->order('2026-12-02 10:00:00', 1000, items: [['經典白T恤', 500, 2]]);
        $pa = $this->pay($a, '2026-12-02 10:05:00');
        $this->refund($pa, 300, '2026-12-05 09:00:00');

        $this->order('2026-12-03 12:00:00', 2000);                                    // 未付款
        $this->order('2026-12-31 23:59:00', 700, Order::STATUS_CANCELLED);            // 月底最後一刻
        $this->order('2027-01-01 00:00:00', 9999);                                    // 下個月，不算

        $data = (new MonthlyReport('2026-12'))->data();
        $s = $data['summary'];

        $this->assertSame(3, $s['orders']);
        $this->assertSame(3700, $s['orders_amount']);
        $this->assertSame(2, $s['paid_count']);
        $this->assertSame(1500, $s['paid_total']);
        $this->assertSame(1, $s['refund_count']);
        $this->assertSame(300, $s['refund_total']);
        $this->assertSame(1, $s['mock_refunds']);
        $this->assertSame(1200, $s['net_total']);
        $this->assertSame(750, $s['avg_order']);

        $this->assertCount(31, $data['daily']);
        $this->assertSame(['orders' => 0, 'paid' => 500, 'refund' => 0, 'net' => 500], $data['daily']['2026-12-01']);
        $this->assertSame(['orders' => 1, 'paid' => 1000, 'refund' => 0, 'net' => 1000], $data['daily']['2026-12-02']);
        $this->assertSame(-300, $data['daily']['2026-12-05']['net']);
        $this->assertSame(1, $data['daily']['2026-12-31']['orders']);

        $this->assertSame(1, $data['byStatus'][Order::STATUS_PAID]['count']);
        $this->assertSame(1, $data['byStatus'][Order::STATUS_PENDING]['count']);
        $this->assertSame(1, $data['byStatus'][Order::STATUS_CANCELLED]['count']);

        $this->assertSame([
            ['name' => '經典白T恤', 'quantity' => 2, 'amount' => 1000],
            ['name' => '帆布托特包', 'quantity' => 1, 'amount' => 500],
        ], $data['topProducts']);

        $nov = (new MonthlyReport('2026-11'))->data()['summary'];
        $this->assertSame(1, $nov['orders']);
        $this->assertSame(0, $nov['paid_total']);
    }

    public function test_refunded_payment_still_counts_as_revenue_in_its_paid_month(): void
    {
        $o = $this->order('2026-11-10 10:00:00', 800);
        $p = $this->pay($o, '2026-11-10 10:01:00');
        $this->refund($p, 800, '2026-12-01 09:00:00');
        $p->update(['status' => Payment::STATUS_REFUNDED]);

        $this->assertSame(800, (new MonthlyReport('2026-11'))->data()['summary']['paid_total']);
        $dec = (new MonthlyReport('2026-12'))->data()['summary'];
        $this->assertSame(0, $dec['paid_total']);
        $this->assertSame(800, $dec['refund_total']);
        $this->assertSame(-800, $dec['net_total']);
    }

    public function test_pdf_view_renders_chinese_content(): void
    {
        $o = $this->order('2026-12-02 10:00:00', 1000, items: [['經典白T恤', 500, 2]]);
        $this->refund($this->pay($o, '2026-12-02 10:05:00'), 200, '2026-12-03 10:00:00');

        $html = view('admin.reports.monthly-pdf', (new MonthlyReport('2026-12'))->data())->render();

        $this->assertStringContainsString('2026-12-01 ～ 2026-12-31', $html);
        $this->assertStringContainsString('NT$ 1,000', $html);
        $this->assertStringContainsString('NT$ 800', $html);
        $this->assertStringContainsString('經典白T恤', $html);
        $this->assertStringContainsString($o->order_no, $html);
        $this->assertStringContainsString('模擬退款', $html);
        $this->assertStringContainsString('DroidSansFallbackFull.ttf', $html);
    }

    public function test_admin_downloads_pdf(): void
    {
        $admin = User::forceCreate(['name' => 'a', 'email' => 'a@a.com', 'password' => 'x', 'is_admin' => true]);
        $this->pay($this->order('2026-12-02 10:00:00', 1000), '2026-12-02 10:05:00');

        $res = $this->actingAs($admin)->get(route('admin.reports.monthly', ['month' => '2026-12']))->assertOk();

        $this->assertSame('application/pdf', $res->headers->get('content-type'));
        $this->assertStringContainsString('monthly-report-2026-12.pdf', $res->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF-', $res->getContent());
        $this->assertLessThan(300_000, strlen($res->getContent()), 'font subsetting should keep the PDF small');
    }

    public function test_defaults_to_current_month_and_validates_input(): void
    {
        Carbon::setTestNow('2026-12-15 12:00:00');
        $admin = User::forceCreate(['name' => 'a', 'email' => 'a@a.com', 'password' => 'x', 'is_admin' => true]);

        $this->actingAs($admin)->get(route('admin.reports.monthly'))
            ->assertOk()->assertHeader('content-disposition', 'attachment; filename=monthly-report-2026-12.pdf');

        $this->actingAs($admin)->get(route('admin.reports.monthly', ['month' => '2026-13']))->assertSessionHasErrors('month');
        $this->actingAs($admin)->get(route('admin.reports.monthly', ['month' => 'abc']))->assertSessionHasErrors('month');
    }

    public function test_requires_admin(): void
    {
        $this->get(route('admin.reports.monthly'))->assertRedirect(route('login'));

        $user = User::forceCreate(['name' => 'u', 'email' => 'u@u.com', 'password' => 'x', 'is_admin' => false]);
        $this->actingAs($user)->get(route('admin.reports.monthly'))->assertForbidden();
    }
}
