<?php

namespace App\ProjectAdmin\Services\Report;

use App\Models\Plan;
use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class SubscriptionsReportService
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

        $groupBy =
            $filters['group_by']
            ?? 'month';

        $now = now();

        $expiringUntil =
            now()->addDays(30);


        /*
        |--------------------------------------------------------------------------
        | Base Query
        |--------------------------------------------------------------------------
        */

        $baseQuery = $this->baseQuery(
            $filters,
            $fromDate,
            $toDate
        );


        /*
        |--------------------------------------------------------------------------
        | Summary
        |--------------------------------------------------------------------------
        */

        $totalSubscriptions = (
            clone $baseQuery
        )->count();


        /*
        |--------------------------------------------------------------------------
        | Active - More Than 30 Days Remaining
        |--------------------------------------------------------------------------
        */

        $activeSubscriptions = (
            clone $baseQuery
        )
            ->where(
                'status',
                'active'
            )
            ->where(
                function ($query) use (
                    $expiringUntil
                ) {

                    $query
                        ->whereNull(
                            'expires_at'
                        )

                        ->orWhere(
                            'expires_at',
                            '>',
                            $expiringUntil
                        );
                }
            )
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Expiring Soon - Next 30 Days
        |--------------------------------------------------------------------------
        */

        $expiringSoon = (
            clone $baseQuery
        )
            ->where(
                'status',
                'active'
            )
            ->whereNotNull(
                'expires_at'
            )
            ->whereBetween(
                'expires_at',
                [
                    $now,
                    $expiringUntil,
                ]
            )
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Expired
        |--------------------------------------------------------------------------
        */

        $expiredSubscriptions = (
            clone $baseQuery
        )
            ->where(
                function ($query) use ($now) {

                    $query
                        ->where(
                            'status',
                            'expired'
                        )

                        ->orWhere(
                            function ($query) use ($now) {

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
                                        $now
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

        $pendingActivation = (
            clone $baseQuery
        )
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

        $suspendedSubscriptions = (
            clone $baseQuery
        )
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

        $cancelledSubscriptions = (
            clone $baseQuery
        )
            ->where(
                'status',
                'cancelled'
            )
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Subscriptions By Period
        |--------------------------------------------------------------------------
        */

        $dateUnit = match ($groupBy) {
            'day' => 'day',
            'year' => 'year',
            default => 'month',
        };

        $subscriptionsByPeriod = (
            clone $baseQuery
        )
            ->selectRaw(
                "DATE_TRUNC('{$dateUnit}', created_at) AS period"
            )
            ->selectRaw(
                'COUNT(*) AS total'
            )
            ->groupBy(
                'period'
            )
            ->orderBy(
                'period'
            )
            ->get()
            ->map(function ($row) use ($groupBy) {

                $period = Carbon::parse(
                    $row->period
                );

                return [
                    'period' => match ($groupBy) {

                        'day' =>
                            $period->format(
                                'd M Y'
                            ),

                        'year' =>
                            $period->format(
                                'Y'
                            ),

                        default =>
                            $period->format(
                                'M Y'
                            ),
                    },

                    'total' =>
                        (int) $row->total,
                ];
            });


        /*
        |--------------------------------------------------------------------------
        | Subscriptions By Plan
        |--------------------------------------------------------------------------
        */

        $subscriptionsByPlan = (
            clone $baseQuery
        )
            ->leftJoin(
                'plans',
                'plans.id',
                '=',
                'subscriptions.plan_id'
            )
            ->selectRaw(
                "COALESCE(plans.name, 'Unassigned') AS plan_name"
            )
            ->selectRaw(
                'COUNT(subscriptions.id) AS total'
            )
            ->groupBy(
                'plans.id',
                'plans.name'
            )
            ->orderByDesc(
                'total'
            )
            ->get()
            ->map(
                fn ($row) => [
                    'plan_name' =>
                        $row->plan_name,

                    'total' =>
                        (int) $row->total,
                ]
            );


        /*
        |--------------------------------------------------------------------------
        | Expiring Within 30 Days
        |--------------------------------------------------------------------------
        */

        $expiringSubscriptions = (
            clone $baseQuery
        )
            ->with([
                'registrationUser',
                'tenant',
                'plan',
            ])
            ->where(
                'status',
                'active'
            )
            ->whereNotNull(
                'expires_at'
            )
            ->whereBetween(
                'expires_at',
                [
                    $now,
                    $expiringUntil,
                ]
            )
            ->orderBy(
                'expires_at'
            )
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Subscription Details
        |--------------------------------------------------------------------------
        */

        $subscriptions = (
            clone $baseQuery
        )
            ->with([
                'registrationUser',
                'tenant',
                'plan',
            ])
            ->orderByDesc(
                'created_at'
            )
            ->get()
            ->map(function ($subscription) {

                $effectiveStatus =
                    $this->effectiveStatus(
                        $subscription
                    );

                $daysRemaining =
                    $this->daysRemaining(
                        $subscription
                    );

                return [
                    'id' =>
                        $subscription->id,

                    'client_name' =>
                        $subscription
                            ->registrationUser
                            ?->name,

                    'client_email' =>
                        $subscription
                            ->registrationUser
                            ?->email,

                    'business_name' =>
                        $subscription
                            ->tenant
                            ?->business_name,

                    'plan_name' =>
                        $subscription
                            ->plan
                            ?->name,

                    'billing_period' =>
                        $subscription
                            ->billing_period,

                    'status' =>
                        $effectiveStatus,

                    'user_limit' =>
                        $subscription
                            ->user_limit,

                    'branch_limit' =>
                        $subscription
                            ->branch_limit,

                    'warehouse_limit' =>
                        $subscription
                            ->warehouse_limit,

                    'starts_at' =>
                        $subscription
                            ->starts_at,

                    'expires_at' =>
                        $subscription
                            ->expires_at,

                    'days_remaining' =>
                        $daysRemaining,

                    'created_at' =>
                        $subscription
                            ->created_at,
                ];
            });


        /*
        |--------------------------------------------------------------------------
        | Selected Plan
        |--------------------------------------------------------------------------
        */

        $selectedPlan = null;

        if (! empty(
            $filters['plan_id']
        )) {

            $selectedPlan = Plan::query()
                ->find(
                    $filters['plan_id']
                );
        }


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

                'group_by' =>
                    $groupBy,

                'plan_id' =>
                    $filters['plan_id']
                    ?? null,

                'plan_name' =>
                    $selectedPlan?->name,

                'billing_period' =>
                    $filters['billing_period']
                    ?? null,

                'status' =>
                    $filters['status']
                    ?? null,

                'search' =>
                    $filters['search']
                    ?? null,
            ],

            'summary' => [

                'total_subscriptions' =>
                    $totalSubscriptions,

                'active' =>
                    $activeSubscriptions,

                'expiring_soon' =>
                    $expiringSoon,

                'expired' =>
                    $expiredSubscriptions,

                'pending_activation' =>
                    $pendingActivation,

                'suspended' =>
                    $suspendedSubscriptions,

                'cancelled' =>
                    $cancelledSubscriptions,
            ],

            'subscriptions_by_period' =>
                $subscriptionsByPeriod,

            'subscriptions_by_plan' =>
                $subscriptionsByPlan,

            'expiring_subscriptions' =>
                $expiringSubscriptions,

            'subscriptions' =>
                $subscriptions,

            'generated_at' =>
                now(),
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Base Query
    |--------------------------------------------------------------------------
    */

    private function baseQuery(
        array $filters,
        Carbon $fromDate,
        Carbon $toDate
    ): Builder {

        $query = Subscription::query()

            ->whereBetween(
                'subscriptions.created_at',
                [
                    $fromDate,
                    $toDate,
                ]
            )

            ->when(
                $filters['plan_id']
                ?? null,

                fn ($query, $planId) =>
                    $query->where(
                        'subscriptions.plan_id',
                        $planId
                    )
            )

            ->when(
                $filters['billing_period']
                ?? null,

                fn ($query, $billingPeriod) =>
                    $query->where(
                        'subscriptions.billing_period',
                        $billingPeriod
                    )
            )

            ->when(
                $filters['search']
                ?? null,

                function (
                    $query,
                    $search
                ) {

                    $query->where(
                        function ($query) use ($search) {

                            $query
                                ->whereHas(
                                    'registrationUser',
                                    function ($query) use ($search) {

                                        $query
                                            ->where(
                                                'name',
                                                'ilike',
                                                "%{$search}%"
                                            )

                                            ->orWhere(
                                                'email',
                                                'ilike',
                                                "%{$search}%"
                                            );
                                    }
                                )

                                ->orWhereHas(
                                    'tenant',
                                    function ($query) use ($search) {

                                        $query
                                            ->where(
                                                'business_name',
                                                'ilike',
                                                "%{$search}%"
                                            )

                                            ->orWhere(
                                                'code',
                                                'ilike',
                                                "%{$search}%"
                                            );
                                    }
                                )

                                ->orWhereHas(
                                    'plan',
                                    function ($query) use ($search) {

                                        $query->where(
                                            'name',
                                            'ilike',
                                            "%{$search}%"
                                        );
                                    }
                                );
                        }
                    );
                }
            );


        /*
        |--------------------------------------------------------------------------
        | Status Filter
        |--------------------------------------------------------------------------
        */

        if (! empty(
            $filters['status']
        )) {

            $this->applyStatusFilter(
                $query,
                $filters['status']
            );
        }

        return $query;
    }


    /*
    |--------------------------------------------------------------------------
    | Status Filter
    |--------------------------------------------------------------------------
    */

    private function applyStatusFilter(
        Builder $query,
        string $status
    ): void {

        $now = now();

        $expiringUntil =
            now()->addDays(30);

        match ($status) {

            'expiring_soon' =>
                $query
                    ->where(
                        'subscriptions.status',
                        'active'
                    )
                    ->whereNotNull(
                        'subscriptions.expires_at'
                    )
                    ->whereBetween(
                        'subscriptions.expires_at',
                        [
                            $now,
                            $expiringUntil,
                        ]
                    ),

            'active' =>
                $query
                    ->where(
                        'subscriptions.status',
                        'active'
                    )
                    ->where(
                        function ($query) use ($now) {

                            $query
                                ->whereNull(
                                    'subscriptions.expires_at'
                                )

                                ->orWhere(
                                    'subscriptions.expires_at',
                                    '>',
                                    $now
                                );
                        }
                    ),

            'expired' =>
                $query->where(
                    function ($query) use ($now) {

                        $query
                            ->where(
                                'subscriptions.status',
                                'expired'
                            )

                            ->orWhere(
                                function ($query) use ($now) {

                                    $query
                                        ->where(
                                            'subscriptions.status',
                                            'active'
                                        )

                                        ->whereNotNull(
                                            'subscriptions.expires_at'
                                        )

                                        ->where(
                                            'subscriptions.expires_at',
                                            '<',
                                            $now
                                        );
                                }
                            );
                    }
                ),

            default =>
                $query->where(
                    'subscriptions.status',
                    $status
                ),
        };
    }


    /*
    |--------------------------------------------------------------------------
    | Effective Status
    |--------------------------------------------------------------------------
    */

    private function effectiveStatus(
        Subscription $subscription
    ): string {

        if (
            $subscription->status
            !== 'active'
        ) {
            return $subscription->status;
        }

        if (
            ! $subscription->expires_at
        ) {
            return 'active';
        }

        if (
            $subscription->expires_at
                ->isPast()
        ) {
            return 'expired';
        }

        if (
            $subscription->expires_at
                ->lte(
                    now()->addDays(30)
                )
        ) {
            return 'expiring_soon';
        }

        return 'active';
    }


    /*
    |--------------------------------------------------------------------------
    | Days Remaining
    |--------------------------------------------------------------------------
    */

    private function daysRemaining(
        Subscription $subscription
    ): ?int {

        if (
            ! $subscription->expires_at
        ) {
            return null;
        }

        $today =
            now()->startOfDay();

        $expiry =
            $subscription
                ->expires_at
                ->copy()
                ->startOfDay();

        if (
            $expiry->lt(
                $today
            )
        ) {
            return 0;
        }

        return (int) $today
            ->diffInDays(
                $expiry
            );
    }
}