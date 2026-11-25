<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Base;

/*
|--------------------------------------------------------------------------
| Trust Proxies
|--------------------------------------------------------------------------
|
| الأساس في Laravel بيقرأ **العناوين** من config('trustedproxy.proxies')
| لحاله، بس **الترويسات** لأ — بياخدها من خاصيّة ثابتة على الكلاس
| وافتراضها بيشمل X-Forwarded-Host و Port و Prefix و AWS-ELB.
|
| فهاد الصنف بيكمّل الناقص: يقرأ الترويسات من نفس ملف الإعدادات، فيصير
| كل قرار توثيق الوسطاء في مكان واحد مشروح.
|
| ==========================================================
| وليش مش في bootstrap/app.php مباشرةً؟
| ==========================================================
|
| جرّبناها هناك أولاً، وكانت **بتوقع التطبيق كله**:
|
|   Uncaught ReflectionException: Class "config" does not exist
|
| إغلاق withMiddleware بينفّذ لحظة ما ينحلّ HTTP Kernel، وهاي اللحظة
| **قبل** LoadConfiguration — فما في config أصلاً. وما بتظهر بأي فحص
| سطحي: php -l بتمرّ، والملف بيبيّن سليماً، والانهيار بيصير على أول
| طلب حقيقي.
|
| هون بنقرأ وقت handle()، يعني بعد الإقلاع الكامل — والقيمة بتجي من
| ملف إعدادات فبتضل صحيحة بعد `php artisan config:cache`.
|
*/
class TrustProxies extends Base
{
    protected function headers()
    {
        $configured = config('trustedproxy.headers');

        return is_int($configured)
            ? $configured
            : parent::headers();
    }
}
