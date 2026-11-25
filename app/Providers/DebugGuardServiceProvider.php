<?php

namespace App\Providers;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

/*
|--------------------------------------------------------------------------
| Debug Guard
|--------------------------------------------------------------------------
|
| APP_DEBUG=true على الإنتاج أو التجهيز تسريب، لا إزعاج.
|
| مع تشغيله، ردّ 500 — و429 كذلك — بيحمل المسار المطلق للملف، وسلسلة
| النداءات، وأسماء الصفوف الداخلية، وأحياناً قيم متغيّرات. يعني أي
| زائر يقدر يرسم بنية التطبيق من رسالة خطأ واحدة.
|
| ==========================================================
| ليش إجبار القيمة، لا رمي استثناء؟
| ==========================================================
|
| الرمي بيوقف الصالونات كلها عن العمل بسبب سطر إعداد. والإجبار بيسكّر
| الثغرة **فوراً** وبيسجّلها critical، والموقع بيضل شغّالاً. يعني
| النتيجة الأمنية نفسها بلا عطل تشغيلي.
|
| وتسجيل critical مقصود: الإعداد لسا غلط في ملف البيئة، ولازم ينتصلّح
| هناك. هذا حارس لا بديل.
|
| ==========================================================
| ليش في register() لا boot()
| ==========================================================
|
| معالج الأخطاء بيُبنى قبل boot على مسارات معيّنة، وقراءة app.debug
| بتصير بعد ما ينحلّ. register() بتسبق كل هذا، فالقيمة بتكون مضبوطة
| قبل أول قارئ لها.
|
| والتسجيل بينتأجّل لـboot(): نظام السجلّات نفسه ما بيكون جاهزاً في
| register()، ونداء Log هناك بيكسر الإقلاع — أي بيحوّل حارساً إلى
| عطل.
|
*/
class DebugGuardServiceProvider extends ServiceProvider
{
    /** البيئات اللي ما بينسمح فيها بالتنقيح إطلاقاً. */
    private const PROTECTED_ENVIRONMENTS = [
        'production',
        'staging',
    ];

    private bool $forced = false;

    public function register(): void
    {
        $environment = (string) $this->app['config']->get('app.env');

        if (! in_array($environment, self::PROTECTED_ENVIRONMENTS, true)) {
            return;
        }

        if (! $this->app['config']->get('app.debug')) {
            return;
        }

        $this->app['config']->set('app.debug', false);

        $this->forced = true;
    }

    public function boot(): void
    {
        if (! $this->forced) {
            return;
        }

        Log::critical(
            'APP_DEBUG was true in a protected environment and has been forced off for this process. '
            . 'Set APP_DEBUG=false in the environment file — this guard closes the leak but does not fix the configuration.',
            ['environment' => $this->app->environment()]
        );
    }
}
