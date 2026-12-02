<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * 綠界全方位金流 (AIO) - 信用卡一次付清
 * 文件：https://developers.ecpay.com.tw/?p=2509
 */
class EcpayService
{
    public function __construct(
        private string $merchantId,
        private string $hashKey,
        private string $hashIv,
        private bool $stage = true,
    ) {
    }

    public static function fromConfig(): self
    {
        return new self(
            config('ecpay.merchant_id'),
            config('ecpay.hash_key'),
            config('ecpay.hash_iv'),
            config('ecpay.stage'),
        );
    }

    public function endpoint(string $name): string
    {
        return config('ecpay.endpoints.' . ($this->stage ? 'stage' : 'production') . '.' . $name);
    }

    /**
     * 為訂單建立一筆付款紀錄，並產生送往綠界的表單參數。
     * 每次付款都使用新的 MerchantTradeNo（綠界不允許重複），付款失敗可重新付款。
     */
    public function createCheckout(Order $order): array
    {
        $payment = $order->payments()->create([
            'merchant_trade_no' => $this->generateTradeNo(),
            'amount'            => $order->total_amount,
            'status'            => Payment::STATUS_PENDING,
        ]);

        $itemName = $order->items
            ->map(fn ($i) => Str::limit(str_replace('#', '', $i->product_name), 50, '') . ' x' . $i->quantity)
            ->implode('#');

        $notifyBase = rtrim(config('ecpay.notify_base_url'), '/');

        $params = [
            'MerchantID'        => $this->merchantId,
            'MerchantTradeNo'   => $payment->merchant_trade_no,
            'MerchantTradeDate' => now()->format('Y/m/d H:i:s'),
            'PaymentType'       => 'aio',
            'TotalAmount'       => (int) $order->total_amount,
            'TradeDesc'         => '訂單 ' . $order->order_no,
            'ItemName'          => Str::limit($itemName, 400, ''),
            'ReturnURL'         => $notifyBase . route('ecpay.notify', [], false),
            'OrderResultURL'    => route('ecpay.result'),
            'ClientBackURL'     => route('orders.show', $order->order_no),
            'ChoosePayment'     => 'Credit',
            'EncryptType'       => 1,
            'CustomField1'      => $order->order_no,
        ];
        $params['CheckMacValue'] = $this->checkMacValue($params);

        return ['action' => $this->endpoint('checkout'), 'params' => $params];
    }

    /** 依綠界規範計算 CheckMacValue (SHA256) */
    public function checkMacValue(array $params): string
    {
        unset($params['CheckMacValue']);
        uksort($params, 'strcasecmp');

        $raw = 'HashKey=' . $this->hashKey;
        foreach ($params as $key => $value) {
            $raw .= '&' . $key . '=' . $value;
        }
        $raw .= '&HashIV=' . $this->hashIv;

        // 對應 .NET UrlEncode 的編碼規則
        $encoded = strtolower(urlencode($raw));
        $encoded = str_replace(
            ['%2d', '%5f', '%2e', '%21', '%2a', '%28', '%29'],
            ['-', '_', '.', '!', '*', '(', ')'],
            $encoded
        );

        return strtoupper(hash('sha256', $encoded));
    }

    public function verify(array $params): bool
    {
        if (empty($params['CheckMacValue'])) {
            return false;
        }

        return hash_equals($this->checkMacValue($params), strtoupper($params['CheckMacValue']));
    }

    /** 主動向綠界查詢交易結果 (QueryTradeInfo) */
    public function queryTrade(string $merchantTradeNo): array
    {
        $params = [
            'MerchantID'      => $this->merchantId,
            'MerchantTradeNo' => $merchantTradeNo,
            'TimeStamp'       => time(),
        ];
        $params['CheckMacValue'] = $this->checkMacValue($params);

        $response = Http::asForm()->timeout(15)->post($this->endpoint('query'), $params);
        parse_str($response->body(), $result);

        if (! $this->verify($result)) {
            throw new \RuntimeException('綠界查詢回應 CheckMacValue 驗證失敗');
        }

        return $result;
    }

    /**
     * 套用綠界付款結果（ReturnURL / OrderResultURL / 主動查詢 共用）。
     * 具冪等性：同一筆付款重複通知不會重複處理。
     * 呼叫前必須已驗證 CheckMacValue。
     */
    public function applyResult(array $data, bool $paid): ?Payment
    {
        return DB::transaction(function () use ($data, $paid) {
            $payment = Payment::where('merchant_trade_no', $data['MerchantTradeNo'] ?? '')
                ->lockForUpdate()
                ->first();

            if (! $payment) {
                Log::warning('ECPay: 找不到付款紀錄', $data);
                return null;
            }

            if (in_array($payment->status, [Payment::STATUS_PAID, Payment::STATUS_REFUNDED], true)) {
                return $payment; // 已處理過（含已退款，避免綠界重送把狀態改回已付款）
            }

            // 模擬付款（廠商後台「模擬付款」）不會真的扣款，正式環境一律不採信，付款維持原狀態
            if (! $this->stage && ($data['SimulatePaid'] ?? '0') === '1') {
                Log::warning('ECPay: 正式環境收到模擬付款通知，已忽略', ['payment' => $payment->id, 'data' => $data]);
                return $payment;
            }

            if ($paid && (int) ($data['TradeAmt'] ?? 0) !== (int) $payment->amount) {
                Log::error('ECPay: 付款金額不符', ['payment' => $payment->id, 'data' => $data]);
                $paid = false;
                $data['RtnMsg'] = '金額不符：' . ($data['TradeAmt'] ?? '');
            }

            $payment->fill([
                'status'        => $paid ? Payment::STATUS_PAID : Payment::STATUS_FAILED,
                'trade_no'      => $data['TradeNo'] ?? $payment->trade_no,
                'rtn_code'      => $data['RtnCode'] ?? ($data['TradeStatus'] ?? null),
                'rtn_msg'       => $data['RtnMsg'] ?? null,
                'payment_type'  => $data['PaymentType'] ?? null,
                'simulate_paid' => ($data['SimulatePaid'] ?? '0') === '1',
                'paid_at'       => $paid && ! empty($data['PaymentDate'])
                    ? Carbon::createFromFormat('Y/m/d H:i:s', $data['PaymentDate'])
                    : ($paid ? now() : null),
                'raw_response'  => $data,
            ])->save();

            $order = $payment->order()->lockForUpdate()->first();
            if ($paid && $order->status === Order::STATUS_PENDING) {
                $order->update(['status' => Order::STATUS_PAID, 'paid_at' => $payment->paid_at]);
                // 只在 pending → paid 的這一次寄出（回呼重送、主動查詢都不會重複寄）
                app(OrderNotifier::class)->paid($order);
            }

            return $payment;
        });
    }

    /** 主動查詢綠界並同步最新付款狀態（本機無法接收 ReturnURL 時很實用） */
    public function syncPayment(Payment $payment): Payment
    {
        $result = $this->queryTrade($payment->merchant_trade_no);
        $status = $result['TradeStatus'] ?? '0';

        if ($status === '1') {
            $this->applyResult($result + ['RtnMsg' => '交易成功（查詢）'], true);
        } elseif ($status !== '0') {
            // 0 = 尚未付款，維持 pending；其他代碼視為失敗
            $this->applyResult($result + ['RtnMsg' => '交易失敗（查詢）代碼 ' . $status], false);
        }

        return $payment->refresh();
    }

    private function generateTradeNo(): string
    {
        // 最長 20 碼英數字
        return 'OS' . now()->format('ymdHis') . strtoupper(Str::random(6));
    }
}
