<?php

namespace App\Shared\Services\Integration;

/*
|--------------------------------------------------------------------------
| توقيع HMAC-SHA256 بين خدمة التفعيل والمنتجات
|--------------------------------------------------------------------------
|
| نفس الصيغة بالاتجاهين:
|
|   X-Activation-Timestamp: <unix seconds>
|   X-Activation-Signature: sha256=<hex(hmac_sha256(secret, "{timestamp}.{body}"))>
|
| body = جسم الطلب الخام كما هو (للـGET = نص فاضي).
| الطابع بيمنع إعادة إرسال طلب قديم (سماحية activation.webhooks.tolerance).
|
*/
final class ProductSignature
{
    public const HEADER_TIMESTAMP = 'X-Activation-Timestamp';

    public const HEADER_SIGNATURE = 'X-Activation-Signature';

    public static function sign(string $secret, int $timestamp, string $body): string
    {
        return 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $body, $secret);
    }

    /** @return array<string, string> */
    public static function headers(string $secret, string $body, ?int $timestamp = null): array
    {
        $timestamp ??= time();

        return [
            self::HEADER_TIMESTAMP => (string) $timestamp,
            self::HEADER_SIGNATURE => self::sign($secret, $timestamp, $body),
        ];
    }

    public static function verify(string $secret, ?string $timestamp, ?string $signature, string $body, ?int $now = null): bool
    {
        if ($timestamp === null || $signature === null || ! ctype_digit($timestamp)) {
            return false;
        }

        $now ??= time();

        if (abs($now - (int) $timestamp) > (int) config('activation.webhooks.tolerance', 300)) {
            return false;
        }

        return hash_equals(self::sign($secret, (int) $timestamp, $body), $signature);
    }
}
