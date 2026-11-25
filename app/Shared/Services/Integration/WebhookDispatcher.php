<?php

namespace App\Shared\Services\Integration;

use App\Jobs\DeliverWebhookJob;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\WebhookDelivery;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/*
|--------------------------------------------------------------------------
| أحداث الاشتراك للمنتجات (webhooks)
|--------------------------------------------------------------------------
|
| الأحداث:
|   subscription.activated        بعد نجاح التجهيز
|   subscription.renewed          تجديد بنفس الخطة أو ترقية (فوري)
|   subscription.changed          تغيّرت الحدود (طلب زيادة/تخفيض، تخفيض مجدول طُبّق)
|   subscription.downgrade_scheduled  تخفيض مستحق عند نهاية الفترة (فيه keep)
|   subscription.expired          انتهى الاشتراك
|   limit_request.updated         طلب تغيير حدود صار له عرض/رفض/تطبيق
|
| الجسم:
|   { "id": "<uuid>", "event": "...", "occurred_at": "...", "tenant": {...},
|     "license": "<JWT>", "data": {...} }
|
| المنتج بيتحقق من التوقيع وبيرد 2xx. id ثابت بين المحاولات (idempotency).
|
*/
class WebhookDispatcher
{
    public function __construct(private readonly LicenseService $licenses)
    {
    }

    /** @param array<string, mixed> $data */
    public function dispatch(Tenant $tenant, string $event, array $data = []): ?WebhookDelivery
    {
        $tenant->loadMissing('product');
        $product = $tenant->product;

        if ($product === null) {
            return null;
        }

        try {
            $license = $this->licenses->issue($tenant);
        } catch (Throwable $e) {
            report($e);
            $license = null;
        }

        $delivery = WebhookDelivery::query()->create([
            'product_id' => $product->id,
            'tenant_id' => $tenant->id,
            'event' => $event,
            'payload' => [
                'id' => (string) Str::uuid(),
                'event' => $event,
                'occurred_at' => now()->toIso8601String(),
                'tenant' => [
                    'id' => (string) $tenant->id,
                    'code' => $tenant->code,
                    'external_ref' => $tenant->external_ref,
                ],
                'license' => $license,
                'data' => $data,
            ],
            'status' => WebhookDelivery::STATUS_PENDING,
            'next_attempt_at' => now(),
        ]);

        DeliverWebhookJob::dispatch($delivery->id)->afterCommit();

        return $delivery;
    }

    public function deliver(WebhookDelivery $delivery): bool
    {
        $delivery->loadMissing('product');
        $product = $delivery->product;

        if ($product === null || $delivery->status === WebhookDelivery::STATUS_DELIVERED) {
            return true;
        }

        $body = json_encode($delivery->payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $attempts = $delivery->attempts + 1;

        try {
            $response = $this->post($product, $product->eventsUrl(), $delivery->event, $body);
            $ok = $response->successful();
            $code = $response->status();
            $error = $ok ? null : mb_substr((string) $response->body(), 0, 1000);
        } catch (Throwable $e) {
            $ok = false;
            $code = null;
            $error = mb_substr($e->getMessage(), 0, 1000);
        }

        $delivery->forceFill([
            'attempts' => $attempts,
            'last_status_code' => $code,
            'last_error' => $error,
            'status' => $ok ? WebhookDelivery::STATUS_DELIVERED : ($attempts >= WebhookDelivery::MAX_ATTEMPTS ? WebhookDelivery::STATUS_FAILED : WebhookDelivery::STATUS_PENDING),
            'delivered_at' => $ok ? now() : null,
            /* مهلة متصاعدة: 1، 2، 4… دقائق، بسقف 6 ساعات. */
            'next_attempt_at' => $ok ? null : now()->addMinutes(min(360, 2 ** max(0, $attempts - 1))),
        ])->save();

        return $ok;
    }

    /* طلب موقّع لمنتج — مستعمل للتجهيز (متزامن) والأحداث. */
    public function post(Product $product, string $url, string $event, string $body): \Illuminate\Http\Client\Response
    {
        return Http::withHeaders(ProductSignature::headers((string) $product->webhook_secret, $body) + [
            'X-Activation-Event' => $event,
            'X-Activation-Product' => $product->code,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])
            ->timeout((int) config('activation.webhooks.timeout', 30))
            ->withBody($body, 'application/json')
            ->post($url);
    }
}
