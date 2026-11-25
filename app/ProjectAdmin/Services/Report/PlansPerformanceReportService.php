<?php

namespace App\ProjectAdmin\Services\Report;

use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class PlansPerformanceReportService
{
    public function generateData(
        array $filters
    ): array {

        $fromDate = Carbon::parse(
            $filters['from_date']
        )->startOfDay();

        $toDate = Carbon::parse(
            $filters['to_date']
        )->endOfDay();


        /*
        |--------------------------------------------------------------------------
        | Plans
        |--------------------------------------------------------------------------
        */

        $plans = Plan::query()

            ->when(
                $filters['plan_id'] ?? null,
                fn ($query, $planId) =>
                    $query->where(
                        'id',
                        $planId
                    )
            )

            ->when(
                array_key_exists(
                    'is_active',
                    $filters
                ),
                fn ($query) =>
                    $query->where(
                        'is_active',
                        $filters['is_active']
                    )
            )

            ->when(
                array_key_exists(
                    'quote_enabled',
                    $filters
                ),
                fn ($query) =>
                    $query->where(
                        'quote_enabled',
                        $filters['quote_enabled']
                    )
            )

            ->when(
                $filters['search'] ?? null,
                fn ($query, $search) =>
                    $query->where(
                        'name',
                        'ilike',
                        "%{$search}%"
                    )
            )

            ->orderBy('id')

            ->get();


        /*
        |--------------------------------------------------------------------------
        | Performance
        |--------------------------------------------------------------------------
        */

        $plansData = $plans->map(
            function (Plan $plan) use (
                $fromDate,
                $toDate
            ) {

                return $this->planPerformance(
                    $plan,
                    $fromDate,
                    $toDate
                );
            }
        );


        /*
        |--------------------------------------------------------------------------
        | Summary
        |--------------------------------------------------------------------------
        */

        $totalSubscriptions =
            $plansData->sum(
                'subscriptions_total'
            );

        $totalRevenue =
            $plansData->sum(
                'revenue'
            );

        $successfulPayments =
            $plansData->sum(
                'successful_payments'
            );


        /*
        |--------------------------------------------------------------------------
        | Top Plan By Subscribers
        |--------------------------------------------------------------------------
        */

        $topPlanBySubscribers =
            $plansData
                ->filter(
                    fn ($plan) =>
                        $plan['subscriptions_total'] > 0
                )
                ->sortByDesc(
                    'subscriptions_total'
                )
                ->first();


        /*
        |--------------------------------------------------------------------------
        | Top Plan By Revenue
        |--------------------------------------------------------------------------
        */

        $topPlanByRevenue =
            $plansData
                ->filter(
                    fn ($plan) =>
                        $plan['revenue'] > 0
                )
                ->sortByDesc(
                    'revenue'
                )
                ->first();


        /*
        |--------------------------------------------------------------------------
        | Response
        |--------------------------------------------------------------------------
        */

        return [

            'filters' => [

                'from_date' =>
                    $fromDate->format(
                        'Y-m-d'
                    ),

                'to_date' =>
                    $toDate->format(
                        'Y-m-d'
                    ),

                'plan_id' =>
                    $filters['plan_id']
                    ?? null,

                'is_active' =>
                    array_key_exists(
                        'is_active',
                        $filters
                    )
                        ? (bool) $filters['is_active']
                        : null,

                'quote_enabled' =>
                    array_key_exists(
                        'quote_enabled',
                        $filters
                    )
                        ? (bool) $filters['quote_enabled']
                        : null,

                'search' =>
                    $filters['search']
                    ?? null,
            ],

            'summary' => [

                'total_plans' =>
                    $plans->count(),

                'active_plans' =>
                    $plans
                        ->where(
                            'is_active',
                            true
                        )
                        ->count(),

                'quote_enabled_plans' =>
                    $plans
                        ->where(
                            'quote_enabled',
                            true
                        )
                        ->count(),

                'total_subscriptions' =>
                    $totalSubscriptions,

                'successful_payments' =>
                    $successfulPayments,

                'total_revenue' =>
                    (float) $totalRevenue,
            ],

            'top_plan_by_subscribers' =>
                $topPlanBySubscribers,

            'top_plan_by_revenue' =>
                $topPlanByRevenue,

            'plans' =>
                $plansData->values(),

            'generated_at' =>
                now(),
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Plan Performance
    |--------------------------------------------------------------------------
    */

    private function planPerformance(
        Plan $plan,
        Carbon $fromDate,
        Carbon $toDate
    ): array {

        /*
        |--------------------------------------------------------------------------
        | Subscriptions Created During Period
        |--------------------------------------------------------------------------
        */

        $subscriptionQuery =
            Subscription::query()

                ->where(
                    'plan_id',
                    $plan->id
                )

                ->whereBetween(
                    'created_at',
                    [
                        $fromDate,
                        $toDate,
                    ]
                );


        /*
        |--------------------------------------------------------------------------
        | Total Subscriptions
        |--------------------------------------------------------------------------
        */

        $subscriptionsTotal =
            (clone $subscriptionQuery)
                ->count();


        /*
        |--------------------------------------------------------------------------
        | Active
        |--------------------------------------------------------------------------
        */

        $activeSubscriptions =
            (clone $subscriptionQuery)

                ->where(
                    'status',
                    'active'
                )

                ->where(
                    function ($query) {

                        $query
                            ->whereNull(
                                'expires_at'
                            )

                            ->orWhere(
                                'expires_at',
                                '>',
                                now()
                            );
                    }
                )

                ->count();


        /*
        |--------------------------------------------------------------------------
        | Expired
        |--------------------------------------------------------------------------
        */

        $expiredSubscriptions =
            (clone $subscriptionQuery)

                ->where(
                    function ($query) {

                        $query
                            ->where(
                                'status',
                                'expired'
                            )

                            ->orWhere(
                                function ($query) {

                                    $query
                                        ->where(
                                            'status',
                                            'active'
                                        )

                                        ->whereNotNull(
                                            'expires_at'
                                        )

                                        ->where(
                                            'expires_at',
                                            '<',
                                            now()
                                        );
                                }
                            );
                    }
                )

                ->count();


        /*
        |--------------------------------------------------------------------------
        | Pending Activation
        |--------------------------------------------------------------------------
        */

        $pendingActivation =
            (clone $subscriptionQuery)

                ->where(
                    'status',
                    'pending_activation'
                )

                ->count();


        /*
        |--------------------------------------------------------------------------
        | Suspended
        |--------------------------------------------------------------------------
        */

        $suspendedSubscriptions =
            (clone $subscriptionQuery)

                ->where(
                    'status',
                    'suspended'
                )

                ->count();


        /*
        |--------------------------------------------------------------------------
        | Cancelled
        |--------------------------------------------------------------------------
        */

        $cancelledSubscriptions =
            (clone $subscriptionQuery)

                ->where(
                    'status',
                    'cancelled'
                )

                ->count();


        /*
        |--------------------------------------------------------------------------
        | Revenue
        |--------------------------------------------------------------------------
        |
        | Revenue counts PAID payments during selected period.
        |
        */

        $paymentQuery =
            Payment::query()

                ->join(
                    'subscriptions',
                    'subscriptions.payment_id',
                    '=',
                    'payments.id'
                )

                ->where(
                    'subscriptions.plan_id',
                    $plan->id
                )

                ->where(
                    'payments.payment_status',
                    'paid'
                )

                ->whereNotNull(
                    'payments.paid_at'
                )

                ->whereBetween(
                    'payments.paid_at',
                    [
                        $fromDate,
                        $toDate,
                    ]
                );


        /*
        |--------------------------------------------------------------------------
        | Successful Payments
        |--------------------------------------------------------------------------
        */

        $successfulPayments =
            (clone $paymentQuery)
                ->count(
                    'payments.id'
                );


        /*
        |--------------------------------------------------------------------------
        | Revenue
        |--------------------------------------------------------------------------
        */

        $revenue =
            (float) (
                (clone $paymentQuery)
                    ->sum(
                        'payments.amount'
                    )
            );


        /*
        |--------------------------------------------------------------------------
        | Average Revenue Per Subscription
        |--------------------------------------------------------------------------
        */

        $averageRevenuePerSubscription =
            $subscriptionsTotal > 0
                ? $revenue
                    / $subscriptionsTotal
                : 0;


        /*
        |--------------------------------------------------------------------------
        | Result
        |--------------------------------------------------------------------------
        */

        return [

            'id' =>
                $plan->id,

            'name' =>
                $plan->name,

            'is_active' =>
                (bool) $plan->is_active,

            'quote_enabled' =>
                (bool) $plan->quote_enabled,

            'user_limit' =>
                $plan->user_limit,

            'branch_limit' =>
                $plan->branch_limit,

            'warehouse_limit' =>
                $plan->warehouse_limit,

            'price_per_user' =>
                (float) $plan->price_per_user,

            'price_per_branch' =>
                (float) $plan->price_per_branch,

            'price_per_warehouse' =>
                (float) $plan->price_per_warehouse,

            'subscriptions_total' =>
                $subscriptionsTotal,

            'active_subscriptions' =>
                $activeSubscriptions,

            'expired_subscriptions' =>
                $expiredSubscriptions,

            'pending_activation' =>
                $pendingActivation,

            'suspended_subscriptions' =>
                $suspendedSubscriptions,

            'cancelled_subscriptions' =>
                $cancelledSubscriptions,

            'successful_payments' =>
                $successfulPayments,

            'revenue' =>
                $revenue,

            'average_revenue_per_subscription' =>
                $averageRevenuePerSubscription,
        ];
    }
}