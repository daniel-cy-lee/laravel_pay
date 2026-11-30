<?php

namespace App\Providers;

use App\Services\EcpayService;
use Illuminate\Support\ServiceProvider;

class EcpayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(EcpayService::class, fn () => EcpayService::fromConfig());
    }
}
