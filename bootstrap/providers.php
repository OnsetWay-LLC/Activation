<?php

use App\Providers\AppServiceProvider;
use App\Providers\DebugGuardServiceProvider;

return [
    /*
    | أولاً عن قصد: بيطفّي app.debug على الإنتاج والتجهيز قبل ما أي
    | مزوّد تاني يقرأها أو يبني معالج أخطاء عليها.
    */
    DebugGuardServiceProvider::class,

    AppServiceProvider::class,
];
