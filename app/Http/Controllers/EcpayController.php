<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\EcpayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EcpayController extends Controller
{
    public function __construct(private EcpayService $ecpay)
    {
    }

    /**
     * ReturnURL：綠界 Server 端背景通知（以此為準）。
     * 必須回應純文字 "1|OK"，否則綠界會重送。
     */
    public function notify(Request $request)
    {
        $data = $request->post();
        Log::info('ECPay notify', $data);

        if (! $this->ecpay->verify($data)) {
            Log::warning('ECPay notify: CheckMacValue 驗證失敗', $data);
            return response('0|CheckMacValue Error', 400)->header('Content-Type', 'text/plain');
        }

        $this->ecpay->applyResult($data, ($data['RtnCode'] ?? '') === '1');

        return response('1|OK')->header('Content-Type', 'text/plain');
    }

    /** OrderResultURL：付款完成後，消費者瀏覽器被導回 */
    public function result(Request $request)
    {
        $data = $request->post();

        if (! $this->ecpay->verify($data)) {
            Log::warning('ECPay result: CheckMacValue 驗證失敗', $data);
            abort(400, 'CheckMacValue 驗證失敗');
        }

        $payment = $this->ecpay->applyResult($data, ($data['RtnCode'] ?? '') === '1');
        abort_unless($payment, 404);

        // 此路由不啟用 session（跨站 POST 不會帶 cookie，啟用會蓋掉使用者原本的登入/購物車 session），
        // 改用 query string 告知訂單頁顯示結果
        return redirect()->route('orders.show', [
            'order'   => $payment->order,
            'payment' => $payment->status === Payment::STATUS_PAID ? 'success' : 'failed',
        ]);
    }
}
