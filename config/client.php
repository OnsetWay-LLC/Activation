<?php

/* موقع التسجيل (العميل): استعادة كلمة المرور. */
return [
    'reset_password_url' => env(
        'CLIENT_RESET_PASSWORD_URL',
        rtrim((string) env('FRONTEND_URL', ''), '/') . '/reset-password'
    ),

    'reset_password_ttl' => (int) env('CLIENT_RESET_PASSWORD_TTL', 30),
];
