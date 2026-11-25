<?php

namespace Tests\Feature\Admin;

use App\Models\AdminPermission;
use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Models\Product;
use App\Models\WebhookDelivery;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\Feature\ActivationTestCase;

/*
|--------------------------------------------------------------------------
| إدارة المنتجات من لوحة المنصة
|--------------------------------------------------------------------------
|
|   1  السر بيظهر مرة وحدة عند الإنشاء/التدوير وما بيرجع بالقراءة
|   2  ما بينحذف منتج عليه باقات · الكود فريد
|   3  الباقة لازم تنربط بمنتج · فلتر الباقات حسب المنتج
|   4  ping موقّع + سجل التسليمات + إعادة المحاولة اليدوية
|   5  الصلاحيات: products.view بيقرأ بس، ما بيعدّل
|
*/
class AdminProductsTest extends ActivationTestCase
{
    public function test_1_webhook_secret_is_shown_once(): void
    {
        $created = $this->withHeaders($this->asAdmin())->postJson('/api/admin/products', [
            'code' => 'restaurant', 'name' => 'Restaurant RMS', 'app_url' => 'https://rms.test',
            'provision_url' => 'https://rms.test/internal/provision', 'is_active' => true,
        ])->assertCreated()->json('data');

        $this->assertStringStartsWith('whsec_', $created['webhook_secret']);
        $this->assertSame($created['webhook_secret'], Product::query()->find($created['id'])->webhook_secret);

        $shown = $this->withHeaders($this->asAdmin())->getJson("/api/admin/products/{$created['id']}")->assertOk()->json('data');
        $this->assertArrayNotHasKey('webhook_secret', $shown);
        $this->assertStringNotContainsString($created['webhook_secret'], json_encode($this->withHeaders($this->asAdmin())->getJson('/api/admin/products')->json()));

        $rotated = $this->withHeaders($this->asAdmin())->postJson("/api/admin/products/{$created['id']}/rotate-secret")->assertOk()->json('data.webhook_secret');
        $this->assertNotSame($created['webhook_secret'], $rotated);

        $this->withHeaders($this->asAdmin())->get('/api/admin/products/license-key')->assertOk()->assertSee('BEGIN PUBLIC KEY');
    }

    public function test_2_products_with_plans_cannot_be_deleted_and_codes_are_unique(): void
    {
        $product = $this->makeProduct();
        $this->withHeaders($this->asAdmin())->postJson('/api/admin/products', ['code' => 'restaurant', 'name' => 'Dup', 'provision_url' => 'https://x.test'])
            ->assertStatus(422)->assertJsonValidationErrors('code');

        $plan = $this->makePlan($product);
        $this->withHeaders($this->asAdmin())->deleteJson("/api/admin/products/{$product->id}")->assertStatus(422);
        $this->assertNotNull($product->fresh());

        $plan->delete();
        $this->withHeaders($this->asAdmin())->deleteJson("/api/admin/products/{$product->id}")->assertOk();
        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_3_plans_belong_to_a_product(): void
    {
        $restaurant = $this->makeProduct();
        $salon = $this->makeProduct('salon');
        $plan = ['name' => 'Basic', 'user_limit' => 5, 'branch_limit' => 1, 'warehouse_limit' => 0, 'price_per_user' => 10, 'price_per_branch' => 20,
            'price_per_warehouse' => 0, 'monthly_discount_percent' => 0, 'quarterly_discount_percent' => 5, 'yearly_discount_percent' => 10,
            'max_additional_discount_percent' => 0, 'is_active' => true];

        $this->withHeaders($this->asAdmin())->postJson('/api/admin/plans', $plan)->assertStatus(422)->assertJsonValidationErrors('product_id');
        $this->withHeaders($this->asAdmin())->postJson('/api/admin/plans', $plan + ['product_id' => $restaurant->id])->assertCreated()
            ->assertJsonPath('data.product.code', 'restaurant');
        $this->makePlan($salon, ['name' => 'Salon Basic']);

        $names = collect($this->withHeaders($this->asAdmin())->getJson("/api/admin/plans?product_id={$restaurant->id}")->assertOk()->json('data'))->pluck('name')->all();
        $this->assertSame(['Basic'], $names);
    }

    public function test_4_ping_is_signed_and_logged_and_can_be_retried(): void
    {
        Http::fakeSequence('restaurant.test/*')->push('down', 503)->push('down', 503)->push(['ok' => true]);
        $product = $this->makeProduct();

        $result = $this->withHeaders($this->asAdmin())->postJson("/api/admin/products/{$product->id}/ping")->assertOk()->json('data');
        $this->assertFalse($result['ok']);
        $this->assertSame(503, $result['status']);

        Http::assertSent(fn ($r) => $r->hasHeader('X-Activation-Event', 'product.ping') && $r->hasHeader('X-Activation-Signature'));

        /* تسليم فاشل بالسجل ← إعادة يدوية بتنجح. */
        $tenant = $this->activeTenant($product);
        WebhookDelivery::query()->whereKeyNot(0)->delete();
        app(\App\Shared\Services\Integration\WebhookDispatcher::class)->dispatch($tenant, 'subscription.changed', ['reason' => 'test']);
        $failed = WebhookDelivery::query()->firstOrFail();
        $this->assertSame(WebhookDelivery::STATUS_PENDING, $failed->status);

        $list = $this->withHeaders($this->asAdmin())->getJson("/api/admin/products/{$product->id}/deliveries")->assertOk()->json('data');
        $this->assertSame($failed->id, $list[0]['id']);

        $this->withHeaders($this->asAdmin())->postJson("/api/admin/products/{$product->id}/deliveries/{$failed->id}/retry")->assertOk()
            ->assertJsonPath('data.status', WebhookDelivery::STATUS_DELIVERED);
    }

    public function test_5_view_permission_cannot_manage(): void
    {
        $role = AdminRole::query()->firstOrCreate(['key' => 'viewer'], ['name' => 'Viewer', 'is_active' => true]);
        $role->permissions()->sync([]);
        $role->permissions()->attach(AdminPermission::query()->where('key', 'products.view')->value('id'));
        $viewer = AdminUser::query()->updateOrCreate(['email' => 'v@test.local'], ['name' => 'V', 'password' => Hash::make('Secret#123'), 'status' => 'active', 'admin_role_id' => $role->id]);
        $product = $this->makeProduct();

        $this->withHeaders($this->asAdmin($viewer))->getJson('/api/admin/products')->assertOk();
        $this->withHeaders($this->asAdmin($viewer))->postJson("/api/admin/products/{$product->id}/rotate-secret")->assertForbidden();
        $this->withHeaders($this->asAdmin($viewer))->deleteJson("/api/admin/products/{$product->id}")->assertForbidden();
        $this->flushHeaders()->getJson('/api/admin/products')->assertUnauthorized();
    }
}
