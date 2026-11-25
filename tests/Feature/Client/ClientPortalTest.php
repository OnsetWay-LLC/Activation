<?php

namespace Tests\Feature\Client;

use App\Models\RegistrationUser;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\ActivationTestCase;

/*
|--------------------------------------------------------------------------
| بوابة العميل (التسجيل والباقات) — كل منتج إله زبائنه وباقاته
|--------------------------------------------------------------------------
*/
class ClientPortalTest extends ActivationTestCase
{
    public function test_1_registration_requires_an_active_product(): void
    {
        Notification::fake();
        $this->makeProduct();
        $this->makeProduct('old', ['is_active' => false]);
        $body = ['name' => 'Owner', 'business_name' => 'Al Bait', 'address' => 'Amman', 'email' => 'new@test.local', 'phone' => '0790000000',
            'password' => 'Secret#123', 'password_confirmation' => 'Secret#123'];

        $this->postJson('/api/client/register', $body)->assertStatus(422)->assertJsonValidationErrors('product');
        $this->postJson('/api/client/register', $body + ['product' => 'old'])->assertStatus(422)->assertJsonValidationErrors('product');
        $this->postJson('/api/client/register', $body + ['product' => 'restaurant'])->assertSuccessful();

        $this->assertSame('restaurant', RegistrationUser::query()->where('email', 'new@test.local')->firstOrFail()->product->code);
    }

    public function test_2_plans_are_listed_per_product(): void
    {
        $restaurant = $this->makeProduct();
        $salon = $this->makeProduct('salon');
        $this->makePlan($restaurant, ['name' => 'RMS Basic']);
        $this->makePlan($salon, ['name' => 'Salon Basic']);
        $this->makePlan($restaurant, ['name' => 'RMS Hidden', 'is_active' => false]);

        $names = collect($this->getJson('/api/client/plans?product=restaurant')->assertOk()->json('data'))->pluck('name')->all();
        $this->assertSame(['RMS Basic'], $names);

        $this->getJson('/api/client/products/restaurant')->assertOk()->assertJsonPath('data.name', 'Restaurant RMS')
            ->assertJsonMissingPath('data.webhook_secret')->assertJsonMissingPath('data.provision_url');
        $this->getJson('/api/client/products/nope')->assertNotFound();

        /* العميل المسجّل بيشوف باقات منتجه حتى بدون ?product. */
        $client = $this->makeClient($salon);
        $names = collect($this->withToken(\PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth::fromUser($client))->getJson('/api/client/plans')->assertOk()->json('data'))->pluck('name')->all();
        $this->assertSame(['Salon Basic'], $names);
    }
}
