<?php

namespace Tests\Feature\ProductApi;

use App\Models\Order;
use App\Models\SubscriptionLimitRequest;
use App\Models\WebhookDelivery;
use App\Shared\Services\Integration\LicenseService;
use Illuminate\Support\Facades\Http;
use Tests\Feature\ActivationTestCase;

/*
|--------------------------------------------------------------------------
| Product API — المنتج بيحكي مع خدمة التفعيل نيابة عن مستأجره
|--------------------------------------------------------------------------
|
|   1  التوقيع: بدونه/سر غلط/طابع قديم = 401 · مستأجر منتج تاني = 404
|   2  الترخيص: JWT موقّع، الحدود الصح، exp ≤ الانتهاء + السماح، ويطلع expired بعد الانتهاء
|   3  الاشتراك: خطط نفس المنتج بس + over حسب الاستعمال المرسل
|   4  طلب حدود: تخفيض تحت الاستعمال بدون keep = 422 · مع keep بينحفظ · إلغاء
|   5  تجديد مع إثبات base64 + تخفيض بيحتاج keep + الخطة لازم من نفس المنتج
|   6  الأدمن بيعطي عرض سعر ← حدث limit_request.updated للمنتج
|
*/
class ProductApiTest extends ActivationTestCase
{
    public function test_1_requests_must_be_signed_by_the_owning_product(): void
    {
        $restaurant = $this->makeProduct('restaurant');
        $salon = $this->makeProduct('salon', ['webhook_secret' => 'whsec_other_product_secret_9876543210']);
        $tenant = $this->activeTenant($restaurant);
        $uri = "/api/product/v1/tenants/{$tenant->id}/license";

        $this->getJson($uri)->assertStatus(401);
        $this->signed('GET', $uri, $restaurant, null, 'whsec_wrong')->assertStatus(401);
        $this->signed('GET', $uri, $restaurant, null, null, time() - 3600)->assertStatus(401);
        $this->signed('GET', $uri, $salon, null, 'whsec_other_product_secret_9876543210')->assertStatus(404);

        $this->signed('GET', $uri, $restaurant)->assertOk();
        /* بالكود كمان. */
        $this->signed('GET', "/api/product/v1/tenants/{$tenant->code}/license", $restaurant)->assertOk();

        /* المفتاح العام عام. */
        $this->get('/api/product/v1/license/public-key')->assertOk()->assertSee('BEGIN PUBLIC KEY');
    }

    public function test_2_license_is_signed_and_carries_status_and_limits(): void
    {
        $product = $this->makeProduct();
        $tenant = $this->activeTenant($product, $this->makePlan($product, ['user_limit' => 9, 'branch_limit' => 4]));

        $token = $this->signed('GET', "/api/product/v1/tenants/{$tenant->id}/license", $product)->assertOk()->json('data.license');
        $claims = app(LicenseService::class)->decode($token);
        $sub = $tenant->subscriptions()->first();

        $this->assertSame(['restaurant', $tenant->id, 'active'], [$claims['aud'], $claims['sub'], $claims['subscription']['status']]);
        $this->assertSame(['users' => 9, 'branches' => 4, 'warehouses' => 0], $claims['limits']);
        $this->assertLessThanOrEqual($sub->expires_at->copy()->addDays(3)->getTimestamp(), $claims['exp']);

        /* توكن معدّل ما بيمر. */
        $parts = explode('.', $token);
        $parts[1] = rtrim(strtr(base64_encode(str_replace('"users":9', '"users":99', base64_decode(strtr($parts[1], '-_', '+/')))), '+/', '-_'), '=');
        try {
            app(LicenseService::class)->decode(implode('.', $parts));
            $this->fail('A tampered license must be rejected.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('signature', $e->getMessage());
        }

        $sub->update(['expires_at' => now()->subDay()]);
        $claims = app(LicenseService::class)->decode(app(LicenseService::class)->issue($tenant->fresh()));
        $this->assertSame('expired', $claims['subscription']['status']);
        $this->assertGreaterThan(time(), $claims['exp'], 'still readable inside the grace period');
    }

    public function test_3_subscription_lists_only_this_products_plans(): void
    {
        $product = $this->makeProduct();
        $other = $this->makeProduct('salon');
        $current = $this->makePlan($product, ['name' => 'Basic', 'user_limit' => 5]);
        $this->makePlan($product, ['name' => 'Small', 'user_limit' => 2]);
        $this->makePlan($other, ['name' => 'Salon Pro']);
        $tenant = $this->activeTenant($product, $current);

        $data = $this->signed('GET', "/api/product/v1/tenants/{$tenant->id}/subscription?usage[users]=4", $product)->assertOk()->json('data');
        $plans = collect($data['plans'])->keyBy('name');

        $this->assertSame(['Basic', 'Small'], $plans->keys()->sort()->values()->all());
        $this->assertTrue($plans['Basic']['current']);
        $this->assertSame('downgrade', $plans['Small']['change_type']);
        $this->assertSame(['users' => 2], $plans['Small']['over']);
        $this->assertSame('active', $data['subscription']['status']);
    }

    public function test_4_limit_requests_from_the_product(): void
    {
        Http::fake();
        $product = $this->makeProduct();
        $tenant = $this->activeTenant($product, $this->makePlan($product, ['user_limit' => 5]));
        $base = "/api/product/v1/tenants/{$tenant->id}/limit-requests";

        $this->signed('POST', $base, $product, ['resource' => 'users', 'direction' => 'decrease', 'quantity' => 2, 'usage' => ['users' => 5]])
            ->assertStatus(422)->assertJsonValidationErrors('keep.users');

        $created = $this->signed('POST', $base, $product, [
            'resource' => 'users', 'direction' => 'decrease', 'quantity' => 2, 'usage' => ['users' => 5],
            'keep' => ['users' => [11, 12, 'u-13']], 'requested_by' => ['id' => 11, 'name' => 'Manager', 'email' => 'm@rest.test'],
        ])->assertCreated()->json('data');

        $row = SubscriptionLimitRequest::query()->findOrFail($created['id']);
        $this->assertSame([3, ['users' => [11, 12, 'u-13']], 'Manager'], [(int) $row->requested_limit, $row->keep_selection, $row->requested_by_name]);

        /* طلب واحد مفتوح بالمرة. */
        $this->signed('POST', $base, $product, ['resource' => 'branches', 'direction' => 'increase', 'quantity' => 1])->assertStatus(422);

        $this->signed('GET', $base, $product)->assertOk()->assertJsonPath('data.requests.0.id', $created['id']);
        $this->signed('POST', "{$base}/{$created['id']}/cancel", $product)->assertOk();
        $this->assertSame(SubscriptionLimitRequest::CANCELLED, $row->fresh()->status);
    }

    public function test_5_renewal_with_a_base64_proof(): void
    {
        Http::fake();
        $product = $this->makeProduct();
        $current = $this->makePlan($product, ['name' => 'Basic', 'user_limit' => 5]);
        $small = $this->makePlan($product, ['name' => 'Small', 'user_limit' => 2]);
        $foreign = $this->makePlan($this->makeProduct('salon'), ['name' => 'Salon']);
        $tenant = $this->activeTenant($product, $current);
        $uri = "/api/product/v1/tenants/{$tenant->id}/renewals";
        $png = base64_encode(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));

        $this->signed('POST', $uri, $product, ['plan_id' => $foreign->id, 'billing_period' => 'monthly', 'payment_method' => 'cash'])
            ->assertStatus(422)->assertJsonValidationErrors('plan_id');

        $this->signed('POST', $uri, $product, ['plan_id' => $small->id, 'billing_period' => 'monthly', 'payment_method' => 'cash', 'usage' => ['users' => 4]])
            ->assertStatus(422)->assertJsonValidationErrors('keep.users');

        $done = $this->signed('POST', $uri, $product, [
            'plan_id' => $current->id, 'billing_period' => 'quarterly', 'payment_method' => 'cliq', 'transaction_reference' => 'CLQ-1',
            'payment_proof' => ['name' => 'proof.png', 'mime' => 'image/png', 'content_base64' => $png],
        ])->assertCreated()->json('data');

        $order = Order::query()->with('payments')->findOrFail($done['order_id']);
        $this->assertSame(['renewal', 'quarterly'], [$order->order_type, $order->billing_period]);
        $this->assertNotNull($order->payments->first()->payment_proof);

        /* ملف مش صورة/PDF مرفوض حتى لو الـmime المعلن صح. */
        $order->update(['status' => 'cancelled']);
        $this->signed('POST', $uri, $product, [
            'plan_id' => $current->id, 'billing_period' => 'monthly', 'payment_method' => 'cash',
            'payment_proof' => ['name' => 'x.png', 'mime' => 'image/png', 'content_base64' => base64_encode('<?php echo 1;')],
        ])->assertStatus(422)->assertJsonValidationErrors('payment_proof');
    }

    public function test_6_admin_quote_notifies_the_product(): void
    {
        Http::fake(['restaurant.test/*' => Http::response(['ok' => true])]);
        $product = $this->makeProduct();
        $tenant = $this->activeTenant($product);
        $id = $this->signed('POST', "/api/product/v1/tenants/{$tenant->id}/limit-requests", $product, ['resource' => 'users', 'direction' => 'increase', 'quantity' => 3])
            ->assertCreated()->json('data.id');

        $this->withHeaders($this->asAdmin())->patchJson("/api/admin/limit-requests/{$id}/quote", ['price' => '25.00', 'valid_days' => 7])->assertOk();

        $event = WebhookDelivery::query()->where('event', 'limit_request.updated')->latest('id')->firstOrFail();
        $this->assertSame([WebhookDelivery::STATUS_DELIVERED, 'quoted', $id], [$event->status, $event->payload['data']['status_event'], $event->payload['data']['request']['id']]);
    }
}
