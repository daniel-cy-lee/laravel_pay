<?php

namespace Tests\Unit;

use App\Services\EcpayService;
use PHPUnit\Framework\TestCase;

class EcpayCheckMacValueTest extends TestCase
{
    /** 綠界官方文件範例 */
    public function test_matches_official_example(): void
    {
        $service = new EcpayService('3002607', 'pwFHCqoQZGmho4w6', 'EkRm7iFT261dpevs');

        $mac = $service->checkMacValue([
            'TradeDesc' => '促銷方案', 'PaymentType' => 'aio', 'MerchantTradeDate' => '2023/03/12 15:30:23',
            'MerchantTradeNo' => 'ecpay20230312153023', 'MerchantID' => '3002607',
            'ReturnURL' => 'https://www.ecpay.com.tw/receive.php', 'ItemName' => 'Apple iphone 15',
            'TotalAmount' => '30000', 'ChoosePayment' => 'ALL', 'EncryptType' => '1',
        ]);

        $this->assertSame('6C51C9E6888DE861FD62FB1DD17029FC742634498FD813DC43D4243B5685B840', $mac);
    }
}
