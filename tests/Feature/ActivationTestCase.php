<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Product;
use App\Models\RegistrationUser;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Shared\Services\Integration\ProductSignature;
use Database\Seeders\ProjectAdmin\AdminRbacSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| أساس اختبارات خدمة التفعيل
|--------------------------------------------------------------------------
|
| قاعدة PostgreSQL مركزية وحدة للاختبار (activation_test[_SUFFIX]) —
| بتنخلق وبتترحّل أول مرة، وجداول البيانات بتنمسح قبل كل اختبار.
| مفاتيح الترخيص بتتولّد بمجلد مؤقت (مش storage الحقيقي).
|
| بيانات الاعتماد من .env (DB_HOST/DB_USERNAME/DB_PASSWORD).
|
*/
abstract class ActivationTestCase extends TestCase
{
    protected const DB = 'activation_test';

    protected const SECRET = 'whsec_test_secret_value_0123456789';

    private static bool $booted = false;

    private static ?string $keyDir = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bindDatabase();
        $this->bindLicenseKeys();

        if (! self::$booted) {
            $this->createDatabase();

            $code = Artisan::call('migrate', ['--database' => 'pgsql', '--path' => 'database/migrations/central', '--force' => true]);
            $code === 0 || $this->fail('Central migrations failed: ' . Artisan::output());

            $code = Artisan::call('migrate', ['--database' => 'pgsql', '--force' => true]);
            $code === 0 || $this->fail('Default migrations failed: ' . Artisan::output());

            app(AdminRbacSeeder::class)->run();
            self::$booted = true;
        }

        DB::statement('TRUNCATE webhook_deliveries, subscription_limit_requests, subscription_logs, subscription_activations,
            subscriptions, payment_receipts, invoices, payments, orders, quotes, tenants, registration_password_reset_tokens,
            registration_users, plans, products, admin_notifications, audit_logs RESTART IDENTITY CASCADE');
    }

    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->app->forgetInstance('tymon.jwt');
        $this->app->forgetInstance('tymon.jwt.auth');
        $this->app['auth']->forgetGuards();

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    private function bindDatabase(): void
    {
        $suffix = preg_replace('/[^a-z0-9_]/', '', strtolower((string) env('TEST_DB_SUFFIX', '')));
        $base = [
            'driver' => 'pgsql', 'host' => env('DB_HOST', '127.0.0.1'), 'port' => env('DB_PORT', '5432'),
            'username' => env('DB_USERNAME', 'postgres'), 'password' => env('DB_PASSWORD', ''),
            'charset' => 'utf8', 'prefix' => '', 'prefix_indexes' => true, 'search_path' => 'public', 'sslmode' => 'prefer',
        ];

        Config::set('database.connections.pgsql', $base + ['database' => self::DB . ($suffix !== '' ? '_' . $suffix : '')]);
        Config::set('database.connections.pg_admin', $base + ['database' => 'postgres']);
        Config::set('database.default', 'pgsql');
        Config::set('queue.default', 'sync');
        DB::purge('pgsql');
    }

    private function createDatabase(): void
    {
        $name = Config::get('database.connections.pgsql.database');
        $admin = DB::connection('pg_admin');

        if (! $admin->selectOne('SELECT 1 FROM pg_database WHERE datname = ?', [$name])) {
            $admin->statement('CREATE DATABASE "' . $name . '"');
        }
    }

    private function bindLicenseKeys(): void
    {
        $fresh = self::$keyDir === null;
        self::$keyDir ??= sys_get_temp_dir() . '/activation-test-keys-' . getmypid();

        Config::set('activation.license.private_key_path', self::$keyDir . '/private.pem');
        Config::set('activation.license.public_key_path', self::$keyDir . '/public.pem');

        if ($fresh) {
            Artisan::call('license:keys', ['--force' => true]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Fixtures
    |--------------------------------------------------------------------------
    */

    protected function makeProduct(string $code = 'restaurant', array $overrides = []): Product
    {
        return Product::query()->create($overrides + [
            'code' => $code, 'name' => ucfirst($code) . ' RMS', 'app_url' => "https://{$code}.test/login",
            'provision_url' => "https://{$code}.test/internal/provision", 'webhook_url' => "https://{$code}.test/internal/events",
            'webhook_secret' => self::SECRET, 'is_active' => true,
        ]);
    }

    protected function makePlan(Product $product, array $overrides = []): Plan
    {
        return Plan::query()->create($overrides + [
            'product_id' => $product->id, 'name' => 'Plan ' . Str::random(4), 'user_limit' => 5, 'branch_limit' => 2,
            'price_per_user' => 10, 'price_per_branch' => 20, 'is_active' => true,
        ]);
    }

    protected function makeClient(Product $product, string $email = 'owner@test.local'): RegistrationUser
    {
        return RegistrationUser::query()->create([
            'product_id' => $product->id, 'name' => 'Owner', 'business_name' => 'Al Bait Restaurant', 'address' => 'Amman',
            'email' => $email, 'phone' => '0790000000', 'password' => 'Secret#123',
            'email_verified_at' => now(), 'status' => 'active',
        ]);
    }

    /** اشتراك مدفوع بانتظار التفعيل (بعد تحقق الأدمن من الدفعة). */
    protected function pendingSubscription(Plan $plan, RegistrationUser $client): Subscription
    {
        $order = Order::query()->create([
            'registration_user_id' => $client->id, 'plan_id' => $plan->id, 'user_limit' => $plan->user_limit, 'branch_limit' => $plan->branch_limit,
            'price_per_user' => $plan->price_per_user, 'price_per_branch' => $plan->price_per_branch, 'billing_period' => 'monthly',
            'base_price' => 90, 'price_after_billing_discount' => 90, 'final_price' => 90, 'status' => 'paid',
        ]);
        $payment = Payment::query()->create(['order_id' => $order->id, 'payment_method' => 'cash', 'amount' => 90, 'payment_status' => 'paid']);

        return Subscription::query()->create([
            'registration_user_id' => $client->id, 'order_id' => $order->id, 'payment_id' => $payment->id, 'plan_id' => $plan->id,
            'billing_period' => 'monthly', 'user_limit' => $plan->user_limit, 'branch_limit' => $plan->branch_limit, 'status' => 'pending_activation',
        ]);
    }

    /** مستأجر مفعّل باشتراك ساري. */
    protected function activeTenant(Product $product, ?Plan $plan = null, string $email = 'owner@test.local'): Tenant
    {
        $plan ??= $this->makePlan($product);
        $client = $this->makeClient($product, $email);
        $subscription = $this->pendingSubscription($plan, $client);
        $tenant = Tenant::query()->create([
            'id' => (string) Str::uuid(), 'code' => $product->codePrefix() . '-' . str_pad((string) $subscription->id, 6, '0', STR_PAD_LEFT),
            'product_id' => $product->id, 'owner_registration_user_id' => $client->id, 'business_name' => $client->business_name,
            'status' => Tenant::STATUS_ACTIVE, 'activated_at' => now(),
        ]);
        $subscription->update(['tenant_id' => $tenant->id, 'status' => 'active', 'starts_at' => now()->subDays(5), 'expires_at' => now()->addDays(25)]);

        return $tenant;
    }

    protected function superAdmin(): AdminUser
    {
        return AdminUser::query()->firstOrCreate(['email' => 'root@test.local'], [
            'name' => 'Root', 'password' => Hash::make('Secret#123'), 'status' => 'active',
            'admin_role_id' => AdminRole::query()->where('key', 'super_admin')->value('id'),
        ]);
    }

    /** @return array<string,string> */
    protected function asAdmin(?AdminUser $admin = null): array
    {
        return ['Authorization' => 'Bearer ' . JWTAuth::fromUser($admin ?? $this->superAdmin()), 'Accept' => 'application/json'];
    }

    /* طلب Product API موقّع بسر المنتج. */
    protected function signed(string $method, string $uri, Product $product, ?array $body = null, ?string $secret = null, ?int $timestamp = null): TestResponse
    {
        $raw = $body === null ? '' : json_encode($body, JSON_THROW_ON_ERROR);
        $headers = ProductSignature::headers($secret ?? self::SECRET, $raw, $timestamp) + ['X-Activation-Product' => $product->code];

        $server = collect($headers)->mapWithKeys(fn ($v, $k) => ['HTTP_' . strtoupper(str_replace('-', '_', $k)) => $v])->all();
        $server['CONTENT_TYPE'] = 'application/json';
        $server['HTTP_ACCEPT'] = 'application/json';

        return $this->call($method, $uri, [], [], [], $server, $raw);
    }
}
