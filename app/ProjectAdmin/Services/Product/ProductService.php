<?php

namespace App\ProjectAdmin\Services\Product;

use App\Models\Product;
use App\Models\WebhookDelivery;
use App\Shared\Services\AuditLogService;
use App\Shared\Services\Integration\WebhookDispatcher;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/*
|--------------------------------------------------------------------------
| المنتجات — إدارة
|--------------------------------------------------------------------------
|
| السر (webhook_secret) بيتولّد هون وبيبين مرة وحدة بس (عند الإنشاء أو
| التدوير) — بعدها مخفي. الأدمن بينسخه لإعدادات المنتج.
|
| الحذف ناعم وممنوع إذا للمنتج خطط أو مستأجرين (تعطيله بدل هيك).
|
*/
class ProductService
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly WebhookDispatcher $webhooks,
    ) {
    }

    public function all(): Collection
    {
        return Product::query()->withCount(['plans', 'tenants'])->orderBy('id')->get();
    }

    public function find(int $id): Product
    {
        return Product::query()->withCount(['plans', 'tenants'])->findOrFail($id);
    }

    /** @return array{0: Product, 1: string} المنتج + السر الصريح (مرة وحدة) */
    public function create(array $data): array
    {
        $secret = $this->newSecret();
        $product = Product::query()->create($this->clean($data) + ['webhook_secret' => $secret]);
        $this->audit->log('product.created', 'product', $product->id, null, $this->snapshot($product));

        return [$this->find($product->id), $secret];
    }

    public function update(int $id, array $data): Product
    {
        $product = Product::query()->findOrFail($id);
        $old = $this->snapshot($product);
        $product->update($this->clean($data));
        $this->audit->log('product.updated', 'product', $product->id, $old, $this->snapshot($product->fresh()));

        return $this->find($product->id);
    }

    public function rotateSecret(int $id): string
    {
        $product = Product::query()->findOrFail($id);
        $secret = $this->newSecret();
        $product->update(['webhook_secret' => $secret]);
        $this->audit->log('product.secret_rotated', 'product', $product->id);

        return $secret;
    }

    public function delete(int $id): void
    {
        $product = $this->find($id);

        if ($product->plans_count > 0 || $product->tenants_count > 0) {
            throw ValidationException::withMessages(['product' => 'This product has plans or customers — deactivate it instead.']);
        }

        $product->delete();
        $this->audit->log('product.deleted', 'product', $product->id, $this->snapshot($product));
    }

    /* طلب اختبار موقّع (product.ping) — بيبين للأدمن إذا الربط شغّال. */
    public function ping(int $id): array
    {
        $product = Product::query()->findOrFail($id);
        $body = json_encode(['event' => 'product.ping', 'product' => $product->code, 'sent_at' => now()->toIso8601String()], JSON_THROW_ON_ERROR);

        try {
            $response = $this->webhooks->post($product, $product->eventsUrl(), 'product.ping', $body);

            return ['ok' => $response->successful(), 'status' => $response->status(), 'body' => mb_substr((string) $response->body(), 0, 500)];
        } catch (Throwable $e) {
            return ['ok' => false, 'status' => null, 'body' => mb_substr($e->getMessage(), 0, 500)];
        }
    }

    public function deliveries(int $productId, ?string $status)
    {
        return WebhookDelivery::query()->with('tenant:id,code,business_name')
            ->where('product_id', $productId)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate(25);
    }

    public function retryDelivery(int $productId, int $deliveryId): WebhookDelivery
    {
        $delivery = WebhookDelivery::query()->where('product_id', $productId)->findOrFail($deliveryId);
        $delivery->update(['status' => WebhookDelivery::STATUS_PENDING, 'attempts' => 0, 'next_attempt_at' => now()]);
        $this->webhooks->deliver($delivery);

        return $delivery->fresh();
    }

    private function clean(array $data): array
    {
        return collect($data)->only(['code', 'name', 'description', 'app_url', 'provision_url', 'webhook_url', 'tenant_code_prefix', 'is_active'])
            ->map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v)
            ->all();
    }

    private function newSecret(): string
    {
        return 'whsec_' . Str::random(48);
    }

    private function snapshot(Product $p): array
    {
        return $p->only(['code', 'name', 'app_url', 'provision_url', 'webhook_url', 'tenant_code_prefix', 'is_active']);
    }
}
