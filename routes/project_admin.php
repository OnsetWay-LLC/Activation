<?php

use Illuminate\Support\Facades\Route;

use App\ProjectAdmin\Controllers\PaymentAccount\PaymentAccountController;
use App\ProjectAdmin\Controllers\Auth\SetupStatusController;
use App\ProjectAdmin\Controllers\Auth\AdminSetupController;
use App\ProjectAdmin\Controllers\Auth\AdminAuthController;
use App\ProjectAdmin\Controllers\Admins\AdminController;
use App\ProjectAdmin\Controllers\Roles\AdminRoleController;
use App\ProjectAdmin\Controllers\Plans\PlanController;
use App\ProjectAdmin\Controllers\UserRegistration\RegistrationController;
use App\ProjectAdmin\Controllers\Payment\PaymentController;
use App\ProjectAdmin\Controllers\Activation\ActivationController;
use App\ProjectAdmin\Controllers\Subscription\SubscriptionController;
use App\ProjectAdmin\Controllers\Tenant\TenantController;
use App\ProjectAdmin\Controllers\Quote\QuoteController;
use App\ProjectAdmin\Controllers\MailSetting\MailSettingController;
use App\ProjectAdmin\Controllers\Dashboard\DashboardController;
use App\ProjectAdmin\Controllers\AuditLog\AuditLogController;
use App\ProjectAdmin\Controllers\Report\ClientsReportController;
use App\ProjectAdmin\Controllers\Report\RevenueReportController;
use App\ProjectAdmin\Controllers\Report\SubscriptionsReportController;
use App\ProjectAdmin\Controllers\Report\PaymentsReportController;
use App\ProjectAdmin\Controllers\Report\PlansPerformanceReportController;
use App\ProjectAdmin\Controllers\Report\ActivationsReportController;
use App\ProjectAdmin\Controllers\AdminNotificationController;
use App\ProjectAdmin\Controllers\Product\ProductController;
// Check if first Super Admin setup is required
Route::get('/setup/status', [
    SetupStatusController::class,
    'show',
]);

// Create first Super Admin - only once
Route::post('/super-admin', [
    AdminSetupController::class,
    'store',
]);


// Login
Route::post('/auth/login', [
    AdminAuthController::class,
    'login',
])->middleware('throttle:5,1');

// Forgot Password
Route::post('/auth/forgot-password', [
    AdminAuthController::class,
    'forgotPassword',
])->middleware('throttle:3,1');

// Reset Password
Route::post('/auth/reset-password', [
    AdminAuthController::class,
    'resetPassword',
])->middleware('throttle:5,1');


Route::middleware([
    'auth:admin-api',
    'admin.token.fresh',
])->group(function () {

    // Current Admin
    Route::get('/auth/me', [
        AdminAuthController::class,
        'me',
    ]);

    // Refresh JWT
    Route::post('/auth/refresh', [
        AdminAuthController::class,
        'refresh',
    ]);

    // Logout
    Route::post('/auth/logout', [
        AdminAuthController::class,
        'logout',
    ]);

    // Change Password
    Route::post('/auth/change-password', [
        AdminAuthController::class,
        'changePassword',
    ]);

    // Get Roles + Permissions
    Route::get('/admins/role-permissions', [
        AdminController::class,
        'rolePermissions',
    ]);

    // Create Admin
    Route::post('/admins', [
        AdminController::class,
        'store',
    ]);


     Route::prefix('roles')->group(function () { //roles
        Route::get('/', [ AdminRoleController::class, 'index', ]);
        Route::get('/{id}', [ AdminRoleController::class, 'show', ]);
        Route::post('/', [  AdminRoleController::class,'store', ]);
        Route::patch('/{id}', [ AdminRoleController::class, 'update', ]);
        Route::delete('/{id}', [ AdminRoleController::class,'destroy', ]);
    });

    Route::prefix('admins')->group(function () {//admins
    Route::get('/role-permissions', [AdminController::class, 'rolePermissions']);
    Route::get('/', [AdminController::class, 'index']);
    Route::get('/{id}', [AdminController::class, 'show']);
    Route::post('/', [AdminController::class, 'store']);
    Route::patch('/{id}', [AdminController::class, 'update']);
    Route::delete('/{id}', [AdminController::class, 'destroy']);
});

/*
| المنتجات: تعريف كل منتج بيشبك على خدمة التفعيل (روابط التجهيز/الأحداث،
| السر المشترك، المفتاح العام للترخيص) + سجل الأحداث المرسلة وإعادتها.
*/
Route::prefix('products')->controller(ProductController::class)->group(function () {
    Route::get('/license-key', 'licenseKey')->middleware('admin.permission:products.view');
    Route::get('/', 'index')->middleware('admin.permission:products.view');
    Route::get('/{id}', 'show')->whereNumber('id')->middleware('admin.permission:products.view');
    Route::post('/', 'store')->middleware('admin.permission:products.manage');
    Route::patch('/{id}', 'update')->whereNumber('id')->middleware('admin.permission:products.manage');
    Route::delete('/{id}', 'destroy')->whereNumber('id')->middleware('admin.permission:products.manage');
    Route::post('/{id}/rotate-secret', 'rotateSecret')->whereNumber('id')->middleware('admin.permission:products.manage');
    Route::post('/{id}/ping', 'ping')->whereNumber('id')->middleware('admin.permission:products.manage');
    Route::get('/{id}/deliveries', 'deliveries')->whereNumber('id')->middleware('admin.permission:products.view');
    Route::post('/{id}/deliveries/{deliveryId}/retry', 'retryDelivery')->whereNumber('id')->whereNumber('deliveryId')->middleware('admin.permission:products.manage');
});

Route::prefix('plans')->group(function () {//plans
    Route::get('/', [PlanController::class, 'index']);
    Route::get('/trashed', [PlanController::class, 'trashed']);
    Route::get('/{id}', [PlanController::class, 'show']);
    Route::post('/', [PlanController::class, 'store']);
    Route::patch('/{id}', [PlanController::class, 'update']);
    Route::delete('/{id}', [PlanController::class, 'destroy']);
    Route::patch('/{id}/restore', [PlanController::class, 'restore']);
});
Route::prefix('registrations')->group(function () {//registrations
    Route::get('/', [RegistrationController::class, 'index']);
    Route::get('/{id}', [RegistrationController::class, 'show']);
    Route::patch('/{id}', [RegistrationController::class, 'update']);
    Route::delete('/{id}', [RegistrationController::class, 'destroy']);
});

Route::prefix('payments')->group(function () {//payments
    Route::get('/', [PaymentController::class, 'index']);
    Route::get('/{id}', [PaymentController::class, 'show']);
    Route::patch('/{id}/verify', [PaymentController::class, 'verify']);
    Route::patch('/{id}/reject', [PaymentController::class, 'reject']);
});

Route::prefix('activations')->group(function () {//activations
    Route::get('/', [ActivationController::class, 'index']);
    Route::get('/{subscriptionId}', [ActivationController::class, 'show']);
    Route::post('/{subscriptionId}/generate', [ActivationController::class, 'generate']);
    Route::post('/{subscriptionId}/send', [ActivationController::class, 'send']);
    Route::post( '/{subscriptionId}/resend', [ ActivationController::class,'resend', ]);
    Route::post('/{subscriptionId}/retry',[ ActivationController::class,'retry', ]);
});

Route::get('/subscriptions', [SubscriptionController::class, 'index']);


Route::get('/tenants', [TenantController::class, 'index'])->middleware('admin.permission:tenants.view');//tenants list
Route::get('/tenants/{id}', [TenantController::class, 'show'])
    ->middleware('admin.permission:tenants.view')
    ->whereUuid('id');

Route::prefix('quotes')->controller(QuoteController::class)->group(function () {//quotes
    Route::get('/', 'index')->middleware('admin.permission:quotes.view');
    Route::get('/{id}', 'show')->middleware('admin.permission:quotes.view')->whereNumber('id');
    Route::patch('/{id}', 'update')->middleware('admin.permission:quotes.update')->whereNumber('id');
    Route::patch('/{id}/approve', 'approve')->middleware('admin.permission:quotes.approve')->whereNumber('id');
    Route::patch('/{id}/reject', 'reject')->middleware('admin.permission:quotes.reject')->whereNumber('id');
    Route::post('/{id}/send', 'send')->middleware('admin.permission:quotes.send')->whereNumber('id');
});

/* طلبات تعديل حدود الاشتراك (+/− يوزرز…) من الصالونات — تسعير/رفض (2026-11-12). */
Route::prefix('limit-requests')->controller(\App\ProjectAdmin\Controllers\LimitRequest\LimitRequestController::class)->group(function () {
    Route::get('/', 'index')->middleware('admin.permission:quotes.view');
    Route::get('/{id}', 'show')->middleware('admin.permission:quotes.view')->whereNumber('id');
    Route::patch('/{id}/quote', 'quote')->middleware('admin.permission:quotes.update')->whereNumber('id');
    Route::patch('/{id}/reject', 'reject')->middleware('admin.permission:quotes.reject')->whereNumber('id');
});

Route::prefix('settings/mail')->controller(MailSettingController::class)->group(function () {
    Route::get('/', 'show')->middleware('admin.permission:mail-settings.view');
    Route::patch('/', 'update')->middleware('admin.permission:mail-settings.update');
    Route::post('/test', 'test')->middleware('admin.permission:mail-settings.test');
});

/*
|--------------------------------------------------------------------------
| Payment Accounts
|--------------------------------------------------------------------------
|
| حساباتنا نحن — وين يحوّل العميل. الأدمن بيكتب، والعميل بيقرأ من
| /api/salon/payment-accounts (محمي بـ client-api).
|
*/

Route::prefix('payment-accounts')->controller(PaymentAccountController::class)->group(function () {
    Route::get('/', 'index')->middleware('admin.permission:payment-accounts.view');
    Route::get('/{id}', 'show')->middleware('admin.permission:payment-accounts.view');
    Route::post('/', 'store')->middleware('admin.permission:payment-accounts.create');
    Route::patch('/{id}', 'update')->middleware('admin.permission:payment-accounts.update');
    Route::delete('/{id}', 'destroy')->middleware('admin.permission:payment-accounts.delete');
});

Route::get('/dashboard/overview', [DashboardController::class, 'overview'])->middleware('admin.permission:dashboard.view');

Route::prefix('quotes')->controller(QuoteController::class)->group(function () {
    Route::get('/', 'index')->middleware('admin.permission:quotes.view');
    Route::get('/{id}', 'show')->middleware('admin.permission:quotes.view')->whereNumber('id');
    Route::patch('/{id}/approve', 'approve')->middleware('admin.permission:quotes.approve')->whereNumber('id');
    Route::patch('/{id}/reject', 'reject')->middleware('admin.permission:quotes.reject')->whereNumber('id');
    Route::post('/{id}/send', 'send')->middleware('admin.permission:quotes.send')->whereNumber('id');
});

Route::prefix('audit-logs')->controller(AuditLogController::class)->group(function () {
    Route::get('/', 'index')->middleware('admin.permission:audit-logs.view');
    Route::get('/{id}', 'show')->middleware('admin.permission:audit-logs.view')->whereNumber('id');
});

Route::prefix('reports')->controller(ClientsReportController::class)->group(function () {
        Route::get('/clients', 'generate')->middleware('admin.permission:reports.view');
    });

 Route::prefix('reports')->controller(RevenueReportController::class)->group(function () {
    Route::get('/revenue', 'generate')->middleware('admin.permission:reports.view');
});

Route::prefix('reports')->controller(SubscriptionsReportController::class)->group(function () {
    Route::get('/subscriptions', 'generate')->middleware('admin.permission:reports.view');

});

Route::prefix('reports')->controller(PaymentsReportController::class)->group(function () {
    Route::get('/payments', 'generate')->middleware('admin.permission:reports.view');
});

Route::prefix('reports')->controller(PlansPerformanceReportController::class)->group(function () {
    Route::get('/plans-performance', 'generate')->middleware('admin.permission:reports.view');
});

Route::prefix('reports')->controller(ActivationsReportController::class)->group(function () {
    Route::get('/activations', 'generate')->middleware('admin.permission:reports.view');
});

Route::prefix('notifications')->controller(AdminNotificationController::class)->middleware('admin.permission:notifications.view')->group(function () {
    Route::get('/', 'index');
    Route::get('/unread-count', 'unreadCount');
    Route::patch('/read-all', 'markAllAsRead');
    Route::patch('/{id}/read', 'markAsRead')->whereNumber('id');
});
});