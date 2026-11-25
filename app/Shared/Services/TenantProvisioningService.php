<?php

namespace App\Shared\Services;

use App\Models\Product;
use App\Models\SubscriptionActivation;
use App\Models\Tenant;
use App\Shared\Services\Integration\WebhookDispatcher;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/*
|--------------------------------------------------------------------------
| تجهيز المستأجر — عند المنتج نفسه
|--------------------------------------------------------------------------
|
| 1. سجل Tenant مركزي (UUID + كود {PREFIX}-{subscription}) بحالة provisioning.
| 2. POST موقّع لـ product.provision_url بالحدث tenant.provision:
|      { event, activation_id, tenant{id,code,name}, owner{name,email,phone,
|        password_hash,email_verified_at}, plan{id,name}, limits,
|        subscription{billing_period,starts_at,expires_at} }
|    المنتج بيجهّز قاعدته/مستخدمه المالك وبيرد 2xx، واختيارياً:
|      { "external_ref": "...", "database_name": "..." }
|    أي رد غير 2xx = فشل → الـJob بيعيد (المنتج لازم يكون idempotent على
|    tenant.id: نفس الطلب مرتين = نفس المستأجر).
| 3. بعد النجاح: Tenant + Subscription + Activation بنفس المعاملة.
| 4. subscription.activated (فيه الترخيص الموقّع) + إشعار الأدمن.
|
| password_hash = bcrypt تبع العميل كما هو — المالك بيدخل المنتج بنفس
| كلمة مروره. (bcrypt بنود: bcryptjs بيقبل $2y$.)
|
*/
class TenantProvisioningService
{
    public function __construct(
        private readonly AdminNotificationService $adminNotificationService,
        private readonly WebhookDispatcher $webhooks,
    ) {
    }

    public function provision(SubscriptionActivation $activation): void
    {
        $subscription = $activation->subscription()->with(['registrationUser', 'plan.product', 'order'])->firstOrFail();
        $owner = $subscription->registrationUser ?? throw new RuntimeException('Registration user not found.');
        $product = $subscription->plan?->product ?? throw new RuntimeException('This plan is not linked to a product.');

        if (! $product->is_active) {
            throw new RuntimeException("Product {$product->code} is inactive.");
        }

        /* محاولة سابقة كمّلت كل شي وما لحقت تسكّر التفعيل. */
        if ($subscription->status !== 'pending_activation') {
            $tenant = $subscription->tenant_id ? Tenant::query()->find($subscription->tenant_id) : null;

            if ($subscription->status === 'active' && $tenant?->status === Tenant::STATUS_ACTIVE) {
                $activation->update(['status' => 'completed', 'completed_at' => $activation->completed_at ?? now(), 'failure_reason' => null]);

                return;
            }

            throw new RuntimeException('Subscription is not pending activation.');
        }

        $code = $product->codePrefix() . '-' . str_pad((string) $subscription->id, 6, '0', STR_PAD_LEFT);

        $tenant = Tenant::query()->where('code', $code)->first() ?? Tenant::query()->create([
            'id' => (string) Str::uuid(),
            'code' => $code,
            'product_id' => $product->id,
            'owner_registration_user_id' => $owner->id,
            'business_name' => $owner->business_name ?: $owner->name,
            'status' => Tenant::STATUS_PROVISIONING,
            'provisioning_started_at' => now(),
            'data' => ['subscription_id' => $subscription->id, 'plan_id' => $subscription->plan_id],
        ]);

        $tenant->update(['status' => Tenant::STATUS_PROVISIONING, 'provisioning_started_at' => now()]);

        $startsAt = Carbon::now();
        $expiresAt = $this->expiration($startsAt, (string) $subscription->billing_period);

        try {
            $result = $this->callProduct($product, [
                'event' => 'tenant.provision',
                'activation_id' => (int) $activation->id,
                'tenant' => ['id' => (string) $tenant->id, 'code' => $tenant->code, 'name' => $tenant->business_name],
                'owner' => [
                    'name' => $owner->name,
                    'email' => $owner->email,
                    'phone' => $owner->phone,
                    'password_hash' => $owner->password,
                    'email_verified_at' => $owner->email_verified_at?->toIso8601String(),
                ],
                'plan' => ['id' => (int) $subscription->plan_id, 'name' => $subscription->plan?->name],
                'limits' => app(SubscriptionChangeService::class)->limitsOf($subscription->order ?? $subscription->plan),
                'subscription' => [
                    'id' => (int) $subscription->id,
                    'billing_period' => $subscription->billing_period,
                    'starts_at' => $startsAt->toIso8601String(),
                    'expires_at' => $expiresAt->toIso8601String(),
                ],
            ]);

            DB::transaction(function () use ($tenant, $subscription, $activation, $startsAt, $expiresAt, $result) {
                $tenant->update([
                    'status' => Tenant::STATUS_ACTIVE,
                    'external_ref' => isset($result['external_ref']) ? mb_substr((string) $result['external_ref'], 0, 190) : $tenant->external_ref,
                    'database_name' => isset($result['database_name']) ? mb_substr((string) $result['database_name'], 0, 150) : $tenant->database_name,
                    'provisioning_completed_at' => now(),
                    'activated_at' => now(),
                ]);

                $subscription->update(['tenant_id' => $tenant->id, 'status' => 'active', 'starts_at' => $startsAt, 'expires_at' => $expiresAt]);
                $activation->update(['status' => 'completed', 'completed_at' => now(), 'failure_reason' => null]);
            });
        } catch (Throwable $exception) {
            $activation->update(['failure_reason' => mb_substr($exception->getMessage(), 0, 2000)]);

            throw $exception;
        }

        try {
            $this->webhooks->dispatch($tenant->fresh(), 'subscription.activated', ['subscription_id' => (int) $subscription->id]);
        } catch (Throwable $e) {
            report($e);
        }

        $this->notifyActivationCompleted($owner->name, $activation->id, $subscription->id, (string) $tenant->id, $product);
    }

    /** @param array<string, mixed> $payload @return array<string, mixed> */
    private function callProduct(Product $product, array $payload): array
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $response = $this->webhooks->post($product, $product->provision_url, 'tenant.provision', $body);

        if (! $response->successful()) {
            throw new RuntimeException("Product {$product->code} rejected provisioning (HTTP {$response->status()}): " . mb_substr((string) $response->body(), 0, 500));
        }

        $json = $response->json();

        return is_array($json) ? $json : [];
    }

    private function expiration(Carbon $startsAt, string $billingPeriod): Carbon
    {
        return match ($billingPeriod) {
            'monthly' => $startsAt->copy()->addMonthNoOverflow(),
            'quarterly' => $startsAt->copy()->addMonthsNoOverflow(3),
            'yearly' => $startsAt->copy()->addYearNoOverflow(),
            default => throw new RuntimeException('Unsupported billing period.'),
        };
    }

    private function notifyActivationCompleted(string $name, int|string $activationId, int|string $subscriptionId, string $tenantId, Product $product): void
    {
        try {
            $this->adminNotificationService->notifyPermission(
                permission: 'activations.view',
                type: 'activation.completed',
                title: 'Customer Activated',
                message: "{$name} has been activated on {$product->name}.",
                entityType: 'activation',
                entityId: $activationId,
                data: ['screen' => 'activations', 'activation_id' => $activationId, 'subscription_id' => $subscriptionId, 'tenant_id' => $tenantId, 'product' => $product->code],
            );
        } catch (Throwable $e) {
            report($e);
        }
    }
}
