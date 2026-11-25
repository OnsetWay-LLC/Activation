<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\TrustProxies;
use Illuminate\Http\Middleware\TrustProxies as BaseTrustProxies;
use Illuminate\Support\Facades\Route;
use App\ProjectAdmin\Middleware\AdminPermissionMiddleware;
use App\ProjectAdmin\Middleware\EnsureAdminTokenIsFresh;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;

return Application::configure(
    basePath: dirname(__DIR__)
)
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',

        then: function () {
            Route::middleware('api')
                ->prefix('api/admin')
                ->group(
                    base_path('routes/project_admin.php')
                );
        },
    )

    ->withMiddleware(function (Middleware $middleware): void {

        $middleware->alias([
            'admin.token.fresh' => EnsureAdminTokenIsFresh::class,
            'admin.permission' => AdminPermissionMiddleware::class,
            'product.signed' => \App\Portal\Middleware\VerifyProductSignature::class,
        ]);


        /*
        |--------------------------------------------------------------------------
        | Baseline API Rate Limit
        |--------------------------------------------------------------------------
        |
        | مجموعة 'api' كانت فيها SubstituteBindings بس — ولا سقف على أي نقطة
        | من الـ 151. نقاط الدخول إلها throttle أشد معرّف على الراوت نفسه،
        | وهذا السقف العام بيحمي الباقي من الإساءة والـ scraping.
        |
        | 120/دقيقة سخي عن قصد: واجهة React بتعمل نداءات متوازية كتير عند
        | تحميل الشاشة، والسقف الضيق بيكسر الاستخدام الطبيعي.
        |
        */

        $middleware->api(prepend: [
            'throttle:120,1',
        ]);


        /*
        |--------------------------------------------------------------------------
        | Trusted Proxies
        |--------------------------------------------------------------------------
        |
        | بدون هذا، $request->ip() بترجّع عنوان آخر وسيط لا عنوان الجهاز
        | — وأمن الحضور قائم عليها بالكامل.
        |
        | القيم والشرح الكامل (ولوازم النشر خلف Cloudflare أو موازن
        | حِمل) في config/trustedproxy.php. الافتراضي loopback وحده،
        | ويُغيَّر من TRUSTED_PROXIES في بيئة التشغيل.
        |
        | ولا نقرأ config() هنا: هذا الإغلاق ينفَّذ قبل
        | LoadConfiguration، فنداء config() فيه يرمي
        | «Class "config" does not exist» على **كل** طلب. (مجرَّبة،
        | لا مفترضة.) القراءة تصير داخل الوسيط وقت handle().
        |
        */

        $middleware->replace(
            BaseTrustProxies::class,
            TrustProxies::class,
        );


        /*
        |--------------------------------------------------------------------------
        | Never Redirect API Guests To A Login Page
        |--------------------------------------------------------------------------
        |
        | Laravel بيحط افتراضياً redirectGuestsTo(fn () => route('login'))، و
        | Authenticate::unauthenticated() بينادي عليه لأي طلب ما بيتعرّف كـ JSON.
        | ما عنا راوت اسمه login (هذا باك إند API)، فالنتيجة 500
        | "Route [login] not defined" بدل 401.
        |
        | بيوقع تحديداً على تنزيل تقرير العملاء، لأنه الطلب الوحيد اللي بيجي
        | بـ Accept: application/pdf بدل application/json.
        |
        */

        $middleware->redirectGuestsTo(
            function ($request) {

                return $request->is('api/*')
                    ? null
                    : route('login');
            }
        );
    })

    ->withExceptions(function (Exceptions $exceptions): void {

        /*
        |--------------------------------------------------------------------------
        | Always Render API Errors As JSON
        |--------------------------------------------------------------------------
        |
        | بدون هذا، أي طلب على api/* ما بيبعت Accept: application/json بينتهي
        | عند redirect()->guest(route('login')) لما يكون غير مصادَق — وما في
        | راوت اسمه login، فبيصير 500 "Route [login] not defined" بدل 401.
        |
        | بيظهر على تنزيل تقرير العملاء تحديداً: المتصفح بيطلب الـ PDF بـ
        | Accept: application/pdf أو *\/*، مش JSON، فالواجهة بتستقبل صفحة
        | HTML خطأ كـ blob بدل رسالة انتهاء جلسة واضحة.
        |
        */

        $exceptions->shouldRenderJsonWhen(
            function ($request) {

                return $request->is('api/*')
                    || $request->expectsJson();
            }
        );


        /*
        | shouldRenderJsonWhen لحاله ما بيكفي: الـ handler لسه بينادي
        | route('login') قبل ما يقرر شكل الرد، فبيتحول الخطأ لـ
        | RouteNotFoundException. هون بنعترض الحالة من أساسها.
        */

        $exceptions->render(
            function (
                AuthenticationException $exception,
                $request
            ) {

                if ($request->is('api/*')) {

                    return response()->json(
                        [
                            'success' => false,

                            'message' =>
                                'Unauthenticated.',
                        ],
                        401
                    );
                }

                return null;
            }
        );
    })

    ->create();