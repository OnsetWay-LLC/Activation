<?php

namespace App\Shared\Services\Integration;

use App\Models\Subscription;
use App\Models\Tenant;
use App\Shared\Services\SubscriptionChangeService;
use Illuminate\Support\Carbon;
use RuntimeException;

/*
|--------------------------------------------------------------------------
| الترخيص — JWT موقّع RS256
|--------------------------------------------------------------------------
|
| المنتج بيتحقق منه بالمفتاح العام (أي مكتبة JWT: jsonwebtoken / jose
| بنود، firebase/php-jwt بـPHP…) وبيقرأ منه الحالة والحدود بدون ما يتصل.
|
| Claims:
|   iss  activation.license.issuer      aud  كود المنتج
|   sub  tenant id (UUID)               jti  معرّف فريد
|   iat / nbf / exp
|   tenant        { id, code, name, external_ref }
|   subscription  { id, status, billing_period, starts_at, expires_at }
|   plan          { id, name }
|   limits        { users, branches, warehouses }   (مع الإضافات المشتراة)
|   pending       تخفيض مجدول { limits, effective_at, keep } أو null
|
| exp = أقرب من: (انتهاء الاشتراك + أيام السماح) و (الآن + max_ttl_days).
| يعني المنتج لازم يجدّد الترخيص دورياً (Product API أو الـwebhooks).
|
*/
class LicenseService
{
    /* بدون حقن بالـconstructor: SubscriptionChangeService ← WebhookDispatcher ← هون (حلقة). */
    private function changes(): SubscriptionChangeService
    {
        return app(SubscriptionChangeService::class);
    }

    public function issue(Tenant $tenant, ?Subscription $subscription = null): string
    {
        return $this->encode($this->claims($tenant, $subscription));
    }

    /** @return array<string, mixed> */
    public function claims(Tenant $tenant, ?Subscription $subscription = null): array
    {
        $tenant->loadMissing('product');
        $subscription ??= $this->changes()->subscriptionFor((string) $tenant->id);
        $subscription?->loadMissing(['plan', 'order', 'pendingOrder']);

        $now = Carbon::now();
        $exp = $now->copy()->addDays(max(1, (int) config('activation.license.max_ttl_days', 30)));

        if ($subscription?->expires_at !== null) {
            $graceEnd = $subscription->expires_at->copy()->addDays(max(0, (int) config('activation.license.grace_days', 3)));
            $exp = $graceEnd->lessThan($exp) ? $graceEnd : $exp;
        }

        /* ترخيص منتهي لازم يضل قابل للقراءة (المنتج بيعرض «انتهى اشتراكك»). */
        if ($exp->lessThanOrEqualTo($now)) {
            $exp = $now->copy()->addHour();
        }

        $limits = $subscription?->order ? $this->changes()->limitsOf($subscription->order) : ['users' => 0, 'branches' => 0, 'warehouses' => 0];

        return [
            'iss' => (string) config('activation.license.issuer'),
            'aud' => (string) $tenant->product?->code,
            'sub' => (string) $tenant->id,
            'jti' => (string) \Illuminate\Support\Str::uuid(),
            'iat' => $now->getTimestamp(),
            'nbf' => $now->getTimestamp() - 60,
            'exp' => $exp->getTimestamp(),
            'tenant' => [
                'id' => (string) $tenant->id,
                'code' => $tenant->code,
                'name' => $tenant->business_name,
                'status' => $tenant->status,
                'external_ref' => $tenant->external_ref,
            ],
            'subscription' => $subscription === null ? null : [
                'id' => (int) $subscription->id,
                'status' => $this->effectiveStatus($subscription),
                'billing_period' => $subscription->billing_period,
                'starts_at' => $subscription->starts_at?->toIso8601String(),
                'expires_at' => $subscription->expires_at?->toIso8601String(),
            ],
            'plan' => $subscription?->plan === null ? null : [
                'id' => (int) $subscription->plan->id,
                'name' => $subscription->plan->name,
            ],
            'limits' => $limits,
            'pending' => $subscription?->pendingOrder === null ? null : [
                'limits' => $this->changes()->limitsOf($subscription->pendingOrder),
                'effective_at' => $subscription->pending_effective_at?->toIso8601String(),
                'keep' => $subscription->pendingOrder->keep_selection,
            ],
        ];
    }

    public function publicKey(): string
    {
        return $this->readKey((string) config('activation.license.public_key_path'), 'public');
    }

    /* «active» اللي تاريخه عدّى بيطلع «expired» حتى لو الـcron لسا ما مرّ. */
    private function effectiveStatus(Subscription $subscription): string
    {
        if ($subscription->status === 'active' && $subscription->expires_at !== null && $subscription->expires_at->isPast()) {
            return 'expired';
        }

        return (string) $subscription->status;
    }

    /** @param array<string, mixed> $claims */
    private function encode(array $claims): string
    {
        $segments = [
            self::b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR)),
            self::b64(json_encode($claims, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)),
        ];

        $key = openssl_pkey_get_private($this->readKey((string) config('activation.license.private_key_path'), 'private'));

        if ($key === false || ! openssl_sign(implode('.', $segments), $signature, $key, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Could not sign the license (invalid private key).');
        }

        $segments[] = self::b64($signature);

        return implode('.', $segments);
    }

    /* للاختبارات وفحص المنتجات: بيتحقق من التوقيع وبيرجّع الـclaims. */
    public function decode(string $token): array
    {
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            throw new RuntimeException('Malformed license.');
        }

        $ok = openssl_verify($parts[0] . '.' . $parts[1], self::unb64($parts[2]), $this->publicKey(), OPENSSL_ALGO_SHA256);

        if ($ok !== 1) {
            throw new RuntimeException('Invalid license signature.');
        }

        return json_decode(self::unb64($parts[1]), true, 512, JSON_THROW_ON_ERROR);
    }

    private function readKey(string $path, string $kind): string
    {
        if (! is_file($path)) {
            throw new RuntimeException("License {$kind} key not found at {$path}. Run: php artisan license:keys");
        }

        return (string) file_get_contents($path);
    }

    private static function b64(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    private static function unb64(string $value): string
    {
        return (string) base64_decode(strtr($value, '-_', '+/') . str_repeat('=', (4 - strlen($value) % 4) % 4));
    }
}
