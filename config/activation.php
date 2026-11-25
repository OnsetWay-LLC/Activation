<?php

/*
|--------------------------------------------------------------------------
| خدمة التفعيل — التراخيص والربط مع المنتجات
|--------------------------------------------------------------------------
|
| license.*   توقيع الترخيص RS256. المفتاح الخاص بيضل هون بس؛ العام
|             بينحط عند كل منتج ليتحقق من الترخيص بدون ما يتصل فينا.
|             توليد الزوج: php artisan license:keys
|
| webhooks.*  مهلة طلب التجهيز/الأحداث، وسماحية فرق الوقت بالتوقيع.
|
*/
return [
    'license' => [
        'issuer' => env('LICENSE_ISSUER', 'onsetway-activation'),
        'private_key_path' => env('LICENSE_PRIVATE_KEY_PATH', storage_path('app/private/license/private.pem')),
        'public_key_path' => env('LICENSE_PUBLIC_KEY_PATH', storage_path('app/private/license/public.pem')),
        /* أيام سماح بعد انتهاء الاشتراك قبل ما ينتهي الترخيص نفسه. */
        'grace_days' => (int) env('LICENSE_GRACE_DAYS', 3),
        /* أقصى عمر للترخيص — المنتج بيجدّده من Product API قبلها. */
        'max_ttl_days' => (int) env('LICENSE_MAX_TTL_DAYS', 30),
    ],

    'webhooks' => [
        'timeout' => (int) env('PRODUCT_WEBHOOK_TIMEOUT', 30),
        /* فرق الوقت المسموح بين طابع التوقيع والساعة (ثواني). */
        'tolerance' => (int) env('PRODUCT_SIGNATURE_TOLERANCE', 300),
    ],
];
