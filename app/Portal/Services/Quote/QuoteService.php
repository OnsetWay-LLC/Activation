<?php

namespace App\Portal\Services\Quote;

use App\Models\Plan;
use App\Models\Quote;
use App\Models\RegistrationUser;
use App\Shared\Services\AdminNotificationService;
use Illuminate\Validation\ValidationException;

class QuoteService
{
    public function __construct(
        private readonly AdminNotificationService $adminNotificationService
    ) {
    }

    public function create(
        RegistrationUser $user,
        array $data
    ): Quote {

        $plan = Plan::query()
            ->whereKey($data['plan_id'])
            ->where('is_active', true)
            ->where('product_id', $user->product_id)
            ->firstOrFail();

        /*
        |--------------------------------------------------------------------------
        | Custom Quote Check
        |--------------------------------------------------------------------------
        |
        | Normal plans cannot use the quote flow.
        |
        */
        if (! $plan->quote_enabled) {
            throw ValidationException::withMessages([
                'plan_id' => [
                    'This plan does not support custom quote requests.',
                ],
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Prevent Multiple Pending Quotes
        |--------------------------------------------------------------------------
        */
        $hasPendingQuote = Quote::query()
            ->where(
                'registration_user_id',
                $user->id
            )
            ->where(
                'status',
                'pending'
            )
            ->exists();

        if ($hasPendingQuote) {
            throw ValidationException::withMessages([
                'quote' => [
                    'You already have a pending quote request.',
                ],
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Calculate Reference Price
        |--------------------------------------------------------------------------
        */

        /* الحقل اختياري — غيابه طلبٌ لصفر مستودعات إضافية. */
        $requestedWarehouses = (int) ($data['requested_warehouses'] ?? 0);

        $monthlyBasePrice = bcadd(
            bcadd(
                bcmul(
                    (string) $data['requested_users'],
                    (string) $plan->price_per_user,
                    2
                ),
                bcmul(
                    (string) $data['requested_branches'],
                    (string) $plan->price_per_branch,
                    2
                ),
                2
            ),
            bcmul(
                (string) $requestedWarehouses,
                (string) $plan->price_per_warehouse,
                2
            ),
            2
        );

        $months = match (
            $data['billing_period']
        ) {
            'monthly' => 1,
            'quarterly' => 3,
            'yearly' => 12,
        };

        $basePrice = bcmul(
            $monthlyBasePrice,
            (string) $months,
            2
        );

        /*
        |--------------------------------------------------------------------------
        | Create Quote
        |--------------------------------------------------------------------------
        */

        $quote = Quote::create([
            'registration_user_id' =>
                $user->id,

            'plan_id' =>
                $plan->id,

            'requested_users' =>
                $data['requested_users'],

            'requested_branches' =>
                $data['requested_branches'],

            'requested_warehouses' =>
                $requestedWarehouses,

            'billing_period' =>
                $data['billing_period'],

            'price_per_user' =>
                $plan->price_per_user,

            'price_per_branch' =>
                $plan->price_per_branch,

            /* لقطة: سعر الباقة بيتغيّر، والعرض المرسَل لأ. */
            'price_per_warehouse' =>
                $plan->price_per_warehouse,

            'base_price' =>
                $basePrice,

            'final_price' =>
                null,

            'status' =>
                'pending',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Notify Allowed Admins
        |--------------------------------------------------------------------------
        */

        $this->adminNotificationService->notifyPermission(
            permission: 'quotes.view',
            type: 'quote.created',
            title: 'New Quote Request',
            message: "{$user->name} submitted a new quote request.",
            entityType: 'quote',
            entityId: $quote->id,
            data: [
                'screen' => 'quotes',
                'quote_id' => $quote->id,
                'client_id' => $user->id,
            ]
        );

        return $quote;
    }

    public function current(
        RegistrationUser $user
    ): ?Quote {

        return Quote::query()
            ->with('plan')
            ->where(
                'registration_user_id',
                $user->id
            )
            ->latest('id')
            ->first();
    }
}