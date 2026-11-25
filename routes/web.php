<?php

use App\Portal\Controllers\Activation\ActivationController;
use App\Portal\Controllers\Registration\EmailVerificationController;
use Illuminate\Support\Facades\Route;

/* روابط الإيميلات: تأكيد البريد + صفحة التفعيل (بتعرض الحالة وزر إعادة المحاولة). */
Route::get('/client/verify-email/{token}', [EmailVerificationController::class, 'verify'])->name('client.email.verify');
Route::get('/client/activate/{token}', [ActivationController::class, 'activate'])->name('client.activation.activate');
Route::post('/client/activate/{token}/retry', [ActivationController::class, 'retry'])->name('client.activation.retry');
