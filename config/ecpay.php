<?php

return [
    'merchant_id' => env('ECPAY_MERCHANT_ID', '3002607'),
    'hash_key'    => env('ECPAY_HASH_KEY', 'pwFHCqoQZGmho4w6'),
    'hash_iv'     => env('ECPAY_HASH_IV', 'EkRm7iFT261dpevs'),
    'stage'       => (bool) env('ECPAY_STAGE', true),

    // 綠界 Server 端背景通知(ReturnURL)需要公開網址；本機開發可填 ngrok 網址
    'notify_base_url' => env('ECPAY_NOTIFY_BASE_URL') ?: env('APP_URL'),

    'endpoints' => [
        'stage' => [
            'checkout' => 'https://payment-stage.ecpay.com.tw/Cashier/AioCheckOut/V5',
            'query'    => 'https://payment-stage.ecpay.com.tw/Cashier/QueryTradeInfo/V5',
        ],
        'production' => [
            'checkout' => 'https://payment.ecpay.com.tw/Cashier/AioCheckOut/V5',
            'query'    => 'https://payment.ecpay.com.tw/Cashier/QueryTradeInfo/V5',
        ],
    ],
];
