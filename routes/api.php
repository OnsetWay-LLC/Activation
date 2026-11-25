<?php

use App\Portal\Controllers\Auth\AuthController;
use App\Portal\Controllers\Order\OrderController;
use App\Portal\Controllers\Payment\PaymentController;
use App\Portal\Controllers\PaymentAccount\PaymentAccountController;
use App\Portal\Controllers\Plan\PlanController;
use App\Portal\Controllers\Product\ProductApiController;
use App\Portal\Controllers\Quote\QuoteController;
use App\Portal\Controllers\Registration\RegistrationController;
use App\Portal\Controllers\Status\OnboardingStatusController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| api/client/* — موقع التسجيل (العميل)
|--------------------------------------------------------------------------
|
| التسجيل على منتج ← تأكيد البريد ← خطة/عرض سعر ← دفع ← تفعيل ← رابط المنتج.
|
*/
Route::prefix('client')->group(function () {
    Route::get('products/{code}', [PlanController::class, 'product']);
    Route::get('plans', [PlanController::class, 'index']);
    Route::get('plans/{id}', [PlanController::class, 'show']);

    Route::post('register', [RegistrationController::class, 'store'])->middleware('throttle:10,1');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:3,1');
    Route::post('reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');

    Route::middleware('auth:client-api')->group(function () {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/refresh', [AuthController::class, 'refresh']);
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('status', OnboardingStatusController::class);
        Route::post('orders', [OrderController::class, 'store']);
        Route::post('orders/{orderId}/payments', [PaymentController::class, 'store']);
        Route::get('payment-accounts', [PaymentAccountController::class, 'index']);
        Route::post('quotes', [QuoteController::class, 'store']);
        Route::get('quotes/current', [QuoteController::class, 'current']);
    });
});

/*
|--------------------------------------------------------------------------
| api/product/v1/* — المنتجات (server-to-server، توقيع HMAC)
|--------------------------------------------------------------------------
*/
Route::get('product/v1/license/public-key', [ProductApiController::class, 'publicKey']);

Route::prefix('product/v1/tenants/{tenant}')->middleware(['product.signed', 'throttle:600,1'])->group(function () {
    Route::get('license', [ProductApiController::class, 'license']);
    Route::get('subscription', [ProductApiController::class, 'subscription']);
    Route::post('renewals', [ProductApiController::class, 'renew']);
    Route::get('limit-requests', [ProductApiController::class, 'limitRequests']);
    Route::post('limit-requests', [ProductApiController::class, 'storeLimitRequest']);
    Route::post('limit-requests/{requestId}/accept', [ProductApiController::class, 'acceptLimitRequest'])->whereNumber('requestId');
    Route::post('limit-requests/{requestId}/decline', [ProductApiController::class, 'declineLimitRequest'])->whereNumber('requestId');
    Route::post('limit-requests/{requestId}/cancel', [ProductApiController::class, 'cancelLimitRequest'])->whereNumber('requestId');
});
