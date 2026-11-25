<?php

namespace Tests\Feature\Provisioning;

use App\Models\SubscriptionActivation;
use App\Models\Tenant;
use App\Models\WebhookDelivery;
use App\Shared\Services\ActivationService;
use App\Shared\Services\Integration\LicenseService;
use App\Shared\Services\Integration\ProductSignature;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\Feature\ActivationTestCase;

/*
|--------------------------------------------------------------------------
| التفعيل ← تجهيز المستأجر عند المنتج
|--------------------------------------------------------------------------
|
|   1  رابط التفعيل ← طلب tenant.provision موقّع بالبيانات الصحيحة ←
|      المستأجر/الاشتراك/التفعيل active + external_ref + حدث subscription.activated
|   2  المنتج رد 500 ← ما في تفعيل، السبب محفوظ، والمحاولة التانية بتكمّل
|   3  الحدث ما وصل ← webhooks:retry بيعيده لما يحين وقته
|   4  منتج معطّل ← التجهيز بيرفض
|
*/
class ProvisioningTest extends ActivationTestCase
{
    public function test_1_activation_link_provisions_the_tenant_at_the_product(): void
    {
        $product = $this->makeProduct();
        $plan = $this->makePlan($product, ['user_limit' => 7, 'branch_limit' => 3]);
        $client = $this->makeClient($product);
        $subscription = $this->pendingSubscription($plan, $client);

        Http::fake([
            'restaurant.test/internal/provision' => Http::response(['external_ref' => 'rest-42', 'database_name' => 'rms_42'], 200),
            'restaurant.test/internal/events' => Http::response(['ok' => true], 200),
        ]);

        $url = app(ActivationService::class)->generate($subscription)['activation_url'];
        $this->get(parse_url($url, PHP_URL_PATH))->assertOk();

        /* طلب التجهيز: موقّع، ومحتواه كامل. */
        Http::assertSent(function (Request $request) use ($client) {
            if ($request->url() !== 'https://restaurant.test/internal/provision') {
                return false;
            }

            $body = $request->body();
            $this->assertTrue(ProductSignature::verify(self::SECRET, $request->header('X-Activation-Timestamp')[0], $request->header('X-Activation-Signature')[0], $body));
            $this->assertSame('tenant.provision', $request->header('X-Activation-Event')[0]);

            $data = json_decode($body, true);
            $this->assertSame('tenant.provision', $data['event']);
            $this->assertSame('RES-000001', $data['tenant']['code']);
            $this->assertSame('Al Bait Restaurant', $data['tenant']['name']);
            $this->assertSame($client->email, $data['owner']['email']);
            $this->assertTrue(password_verify('Secret#123', $data['owner']['password_hash']), 'the owner keeps the same password');
            $this->assertSame(['users' => 7, 'branches' => 3, 'warehouses' => 0], $data['limits']);
            $this->assertSame('monthly', $data['subscription']['billing_period']);

            return true;
        });

        $tenant = Tenant::query()->firstOrFail();
        $this->assertSame([Tenant::STATUS_ACTIVE, 'rest-42', 'rms_42', (int) $product->id], [$tenant->status, $tenant->external_ref, $tenant->database_name, (int) $tenant->product_id]);
        $this->assertSame(['active', $tenant->id], [$subscription->fresh()->status, $subscription->fresh()->tenant_id]);
        $this->assertSame('completed', SubscriptionActivation::query()->value('status'));

        /* الحدث وصل ومعه ترخيص موقّع صالح لهالمستأجر. */
        $event = WebhookDelivery::query()->where('event', 'subscription.activated')->firstOrFail();
        $this->assertSame(WebhookDelivery::STATUS_DELIVERED, $event->status);
        $claims = app(LicenseService::class)->decode($event->payload['license']);
        $this->assertSame(['restaurant', $tenant->id, 7], [$claims['aud'], $claims['sub'], $claims['limits']['users']]);

        /* صفحة الحالة للعميل: جاهز + رابط المنتج. */
        $status = $this->withToken(\PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth::fromUser($client))->getJson('/api/client/status')->assertOk()->json('data');
        $this->assertTrue($status['ready']);
        $this->assertSame('https://restaurant.test/login', $status['product']['app_url']);
    }

    public function test_2_a_failing_product_keeps_the_activation_retryable(): void
    {
        $product = $this->makeProduct();
        $subscription = $this->pendingSubscription($this->makePlan($product), $this->makeClient($product));
        $activation = app(ActivationService::class)->generate($subscription)['activation'];

        Http::fakeSequence('restaurant.test/internal/provision')->push('database down', 500)->push(['external_ref' => 'r-1'], 201);
        Http::fake(['restaurant.test/internal/events' => Http::response('', 204)]);

        $service = app(\App\Shared\Services\TenantProvisioningService::class);

        try {
            $service->provision($activation->fresh());
            $this->fail('A 500 from the product must fail provisioning.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('HTTP 500', $e->getMessage());
        }

        $this->assertSame('pending_activation', $subscription->fresh()->status);
        $this->assertStringContainsString('database down', (string) $activation->fresh()->failure_reason);
        $this->assertSame(Tenant::STATUS_PROVISIONING, Tenant::query()->value('status'));

        /* نفس المستأجر (نفس id) بالمحاولة التانية — المنتج idempotent عليه. */
        $firstId = Tenant::query()->value('id');
        $service->provision($activation->fresh());
        $this->assertSame([1, $firstId, Tenant::STATUS_ACTIVE], [Tenant::query()->count(), Tenant::query()->value('id'), Tenant::query()->value('status')]);
        $this->assertNull($activation->fresh()->failure_reason);
    }

    public function test_3_undelivered_events_are_retried_when_due(): void
    {
        $product = $this->makeProduct();
        $tenant = $this->activeTenant($product);

        Http::fakeSequence('restaurant.test/internal/events')->push('', 503)->push(['ok' => true], 200);

        $delivery = app(\App\Shared\Services\Integration\WebhookDispatcher::class)->dispatch($tenant, 'subscription.renewed', ['x' => 1]);
        $delivery->refresh();
        $this->assertSame([WebhookDelivery::STATUS_PENDING, 1, 503], [$delivery->status, $delivery->attempts, $delivery->last_status_code]);
        $this->assertTrue($delivery->next_attempt_at->isFuture());

        /* قبل وقتها ما بتنعاد. */
        Artisan::call('webhooks:retry');
        $this->assertSame(1, $delivery->fresh()->attempts);

        $this->travel(2)->minutes();
        Artisan::call('webhooks:retry');
        $this->assertSame([WebhookDelivery::STATUS_DELIVERED, 2], [$delivery->fresh()->status, $delivery->fresh()->attempts]);

        /* نفس id الحدث بالمحاولتين (idempotency عند المنتج). */
        $ids = collect(Http::recorded())->map(fn ($pair) => json_decode($pair[0]->body(), true)['id'])->unique();
        $this->assertCount(1, $ids);
    }

    public function test_4_an_inactive_product_is_not_provisioned(): void
    {
        $product = $this->makeProduct('salon', ['is_active' => false]);
        $subscription = $this->pendingSubscription($this->makePlan($product), $this->makeClient($product));
        $activation = app(ActivationService::class)->generate($subscription)['activation'];
        Http::fake();

        $this->expectExceptionMessage('inactive');
        app(\App\Shared\Services\TenantProvisioningService::class)->provision($activation);
    }
}
