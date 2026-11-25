<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command(
    'onboarding:send-plan-reminders'
)
    ->dailyAt('09:00')
    ->withoutOverlapping();

Schedule::command(
    'onboarding:expire-stale'
)
    ->dailyAt('02:00')
    ->withoutOverlapping();

/*
| 60 مش 30: مع retry_after=600 و tries=3، أسوأ تشغيل شرعي بيوصل
| 1800 ثانية = 30 دقيقة بالضبط — والـ reaper بيقيس من used_at اللي
| أبكر من لحظة الحجز. 30 يعني صفر هامش؛ 60 بيعطي نصف ساعة انتظار طابور.
*/

Schedule::command(
    'activations:reap-stuck',
    ['--minutes' => 60]
)
    ->everyTenMinutes()
    ->withoutOverlapping();

/*
| يخلّي subscriptions.status يوافق expires_at. بدونه العمود بيضل
| 'active' للأبد والتقارير بتناقض القائمة.
*/

Schedule::command(
    'subscriptions:expire'
)
    ->dailyAt('01:00')
    ->withoutOverlapping();

/*
| تنظيف توكنات إعادة التعيين. ما كان في تنظيف لأي واحد منهم،
| فالجداول كانت بتكبر بلا سقف وتحمل hash كل طلب صار في عمر النظام.
|
| 03:40 مش ساعة كاملة: ما بنزاحم أوامر الساعة الكاملة.
*/

Schedule::command(
    'tokens:purge-password-resets'
)
    ->dailyAt('03:40')
    ->withoutOverlapping();

/*
| تخفيض الخطة بيصير ساري آخر الفترة المدفوعة ← كل ساعة.
*/

Schedule::command(
    'subscriptions:apply-changes'
)
    ->hourly()
    ->withoutOverlapping();

/*
| أحداث المنتجات اللي ما وصلت (المنتج كان واقف) ← إعادة حسب next_attempt_at.
*/
Schedule::command(
    'webhooks:retry'
)
    ->everyMinute()
    ->withoutOverlapping();
