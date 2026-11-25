<?php

namespace App\Portal\Services\Order;

use App\Models\Order;
use App\Models\Plan;
use App\Models\RegistrationUser;
use App\Shared\Services\PlanPricingService;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        private readonly PlanPricingService $pricingService
    ) {
    }

    public function create(
        RegistrationUser $registrationUser,
        array $data
    ): Order {
        /*
        |--------------------------------------------------------------------------
        | Registration must be verified
        |--------------------------------------------------------------------------
        */

        if (! $registrationUser->email_verified_at) {
            abort(
                403,
                'Email address must be verified before creating an order.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Get Active Plan
        |--------------------------------------------------------------------------
        */

        /* الخطة لازم تكون من منتج العميل نفسه. */
        $plan = Plan::query()
            ->where('is_active', true)
            ->where('product_id', $registrationUser->product_id)
            ->findOrFail($data['plan_id']);

        /*
        | عميل مفعّل ما بيعمل «طلب جديد» (كان بيجهّز مستأجر تاني) — التجديد/
        | الترقية/التخفيض من داخل المنتج (Product API).
        */
        if (\App\Models\Subscription::query()->where('registration_user_id', $registrationUser->id)->whereNotNull('tenant_id')->exists()) {
            abort(409, 'You already have an active account — renew or change your plan from inside the product.');
        }


        /*
        |--------------------------------------------------------------------------
        | Billing Period
        |--------------------------------------------------------------------------
        */

        $billingPeriod = $data['billing_period'];

        [$months, $discountPercent] =
            $this->getBillingData(
                $plan,
                $billingPeriod
            );


        /*
        |--------------------------------------------------------------------------
        | Calculate Pricing
        |--------------------------------------------------------------------------
        */

        $prices =
            $this->pricingService->calculateAllPrices($plan);

        $baseMonthlyPrice =
            $prices['base_monthly_price'];

        $basePrice = $this->roundMoney(
            bcmul(
                $baseMonthlyPrice,
                (string) $months,
                4
            )
        );

        $priceAfterBillingDiscount =
            $prices["{$billingPeriod}_price"];

        $billingDiscountAmount =
            $this->roundMoney(
                bcsub(
                    $basePrice,
                    $priceAfterBillingDiscount,
                    4
                )
            );


        /*
        |--------------------------------------------------------------------------
        | Create Order Snapshot
        |--------------------------------------------------------------------------
        */

        return DB::transaction(
            function () use (
                $registrationUser,
                $plan,
                $billingPeriod,
                $discountPercent,
                $basePrice,
                $billingDiscountAmount,
                $priceAfterBillingDiscount
            ) {
                $order = Order::create([

                    'registration_user_id' =>
                        $registrationUser->id,

                    'plan_id' =>
                        $plan->id,


                    /*
                    |--------------------------------------------------------------------------
                    | Plan Snapshot
                    |--------------------------------------------------------------------------
                    */

                    'user_limit' =>
                        $plan->user_limit,

                    'branch_limit' =>
                        $plan->branch_limit,

                    'warehouse_limit' =>
                        $plan->warehouse_limit,

                    'price_per_user' =>
                        $plan->price_per_user,

                    'price_per_branch' =>
                        $plan->price_per_branch,

                    'price_per_warehouse' =>
                        $plan->price_per_warehouse,


                    /*
                    |--------------------------------------------------------------------------
                    | Billing Snapshot
                    |--------------------------------------------------------------------------
                    */

                    'billing_period' =>
                        $billingPeriod,

                    'base_price' =>
                        $basePrice,

                    'billing_discount_percent' =>
                        $discountPercent,

                    'billing_discount_amount' =>
                        $billingDiscountAmount,

                    'price_after_billing_discount' =>
                        $priceAfterBillingDiscount,


                    /*
                    |--------------------------------------------------------------------------
                    | Additional Discount
                    |--------------------------------------------------------------------------
                    |
                    | حالياً ما في خصم خاص.
                    | لاحقاً Admin/Quote ممكن يضيفه.
                    |
                    */

                    'additional_discount_type' =>
                        null,

                    'additional_discount_value' =>
                        null,

                    'additional_discount_amount' =>
                        '0.00',


                    /*
                    |--------------------------------------------------------------------------
                    | Final Price
                    |--------------------------------------------------------------------------
                    */

                    'final_price' =>
                        $priceAfterBillingDiscount,


                    /*
                    |--------------------------------------------------------------------------
                    | Status
                    |--------------------------------------------------------------------------
                    */

                    'status' =>
                        'pending_payment',
                ]);

                return $order
                    ->load('plan');
            }
        );
    }


    /**
     * لقطة الخطة والسعر لطلب (جديد أو تجديد) — نفس حسبة create() بالضبط.
     *
     * @return array<string, mixed>
     */
    public function snapshot(Plan $plan, string $billingPeriod): array
    {
        [$months, $discountPercent] = $this->getBillingData($plan, $billingPeriod);
        $prices = $this->pricingService->calculateAllPrices($plan);
        $basePrice = $this->roundMoney(bcmul($prices['base_monthly_price'], (string) $months, 4));
        $after = $prices["{$billingPeriod}_price"];

        return [
            'plan_id' => $plan->id,
            'user_limit' => $plan->user_limit,
            'branch_limit' => $plan->branch_limit,
            'warehouse_limit' => $plan->warehouse_limit,
            'price_per_user' => $plan->price_per_user,
            'price_per_branch' => $plan->price_per_branch,
            'price_per_warehouse' => $plan->price_per_warehouse,
            'billing_period' => $billingPeriod,
            'base_price' => $basePrice,
            'billing_discount_percent' => $discountPercent,
            'billing_discount_amount' => $this->roundMoney(bcsub($basePrice, $after, 4)),
            'price_after_billing_discount' => $after,
            'additional_discount_type' => null,
            'additional_discount_value' => null,
            'additional_discount_amount' => '0.00',
            'final_price' => $after,
        ];
    }

    private function getBillingData(
        Plan $plan,
        string $billingPeriod
    ): array {
        return match ($billingPeriod) {

            'monthly' => [
                1,
                (string) $plan->monthly_discount_percent,
            ],

            'quarterly' => [
                3,
                (string) $plan->quarterly_discount_percent,
            ],

            'yearly' => [
                12,
                (string) $plan->yearly_discount_percent,
            ],

            default => abort(
                422,
                'Invalid billing period.'
            ),
        };
    }


    private function roundMoney(string $amount): string
    {
        return bcadd(
            $amount,
            '0.005',
            2
        );
    }
}