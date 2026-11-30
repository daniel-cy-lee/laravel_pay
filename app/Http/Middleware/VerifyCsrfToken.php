<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        // 綠界由外部 POST 回來，無法帶 CSRF token（改以 CheckMacValue 驗證）
        'ecpay/notify',
        'ecpay/result',
    ];
}
