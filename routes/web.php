<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EcpayController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

// 前台
Route::get('/', [ShopController::class, 'index'])->name('shop');
Route::get('/cart', [ShopController::class, 'cart'])->name('cart');
Route::post('/cart/{product}', [ShopController::class, 'addToCart'])->name('cart.add');
Route::put('/cart', [ShopController::class, 'updateCart'])->name('cart.update');
Route::get('/checkout', [ShopController::class, 'checkout'])->name('checkout');
Route::post('/checkout', [ShopController::class, 'placeOrder'])->name('checkout.store');

Route::get('/orders/lookup', [OrderController::class, 'lookup'])->name('orders.lookup');
Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
Route::post('/orders/{order}/pay', [OrderController::class, 'pay'])->name('orders.pay');

// 綠界回呼：不使用 session / CSRF（以 CheckMacValue 驗證）
Route::withoutMiddleware([
    \App\Http\Middleware\EncryptCookies::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \App\Http\Middleware\VerifyCsrfToken::class,
])->prefix('ecpay')->name('ecpay.')->group(function () {
    Route::post('/notify', [EcpayController::class, 'notify'])->name('notify');
    Route::post('/result', [EcpayController::class, 'result'])->name('result');
});

// 後台
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/orders');
    Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::patch('/orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');
    Route::post('/orders/{order}/payments/{payment}/refund', [Admin\OrderController::class, 'refund'])->name('orders.payments.refund');
    Route::post('/orders/{order}/payments/{payment}/sync', [Admin\OrderController::class, 'syncPayment'])->name('orders.payments.sync');
    Route::get('/reports/monthly', [Admin\ReportController::class, 'monthly'])->name('reports.monthly');
    Route::resource('products', Admin\ProductController::class)->except('show');
});
