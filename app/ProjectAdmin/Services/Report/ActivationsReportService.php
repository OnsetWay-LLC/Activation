<?php

namespace App\ProjectAdmin\Services\Report;

use App\Models\Plan;
use App\Models\SubscriptionActivation;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class ActivationsReportService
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

        $totalActivations = (
            clone $baseQuery
        )->count();

        $pendingActivations = (
            clone $baseQuery
        )
            ->where(
                'status',
                'pending'
            )
            ->count();

        $processingActivations = (
            clone $baseQuery
        )
            ->where(
                'status',
                'processing'
            )
            ->count();

        $activated = (
            clone $baseQuery
        )
            ->where(
                'status',
                'completed'
            )
            ->count();

        $failed = (
            clone $baseQuery
        )
            ->where(
                'status',
                'failed'
            )
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Activations By Period
        |--------------------------------------------------------------------------
        */

        $dateUnit = match ($groupBy) {
            'day' => 'day',
            'year' => 'year',
            default => 'month',
        };

        $activationsByPeriod = (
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
        | Activations By Status
        |--------------------------------------------------------------------------
        */

        $activationsByStatus = (
            clone $baseQuery
        )
            ->select(
                'status'
            )
            ->selectRaw(
                'COUNT(*) AS total'
            )
            ->groupBy(
                'status'
            )
            ->orderByDesc(
                'total'
            )
            ->get()
            ->map(
                fn ($row) => [
                    'status' =>
                        $row->status,

                    'label' =>
                        $this->statusLabel(
                            $row->status
                        ),

                    'total' =>
                        (int) $row->total,
                ]
            );


        /*
        |--------------------------------------------------------------------------
        | Failed Activations
        |--------------------------------------------------------------------------
        */

        $failedActivations = (
            clone $baseQuery
        )
            ->with([
                'subscription.registrationUser',
                'subscription.tenant',
                'subscription.plan',
            ])
            ->where(
                'status',
                'failed'
            )
            ->latest('id')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Activation Details
        |--------------------------------------------------------------------------
        */

        $activations = (
            clone $baseQuery
        )
            ->with([
                'subscription.registrationUser',
                'subscription.tenant',
                'subscription.plan',
            ])
            ->latest('id')
            ->get()
            ->map(function ($activation) {

                $subscription =
                    $activation->subscription;

                return [
                    'id' =>
                        $activation->id,

                    'subscription_id' =>
                        $activation->subscription_id,

                    'client_name' =>
                        $subscription
                            ?->registrationUser
                            ?->name,

                    'client_email' =>
                        $subscription
                            ?->registrationUser
                            ?->email,

                    'business_name' =>
                        $subscription
                            ?->tenant
                            ?->business_name,

                    'plan_name' =>
                        $subscription
                            ?->plan
                            ?->name,

                    'status' =>
                        $activation->status,

                    'status_label' =>
                        $this->statusLabel(
                            $activation->status
                        ),

                    'generated_at' =>
                        $activation->generated_at,

                    'sent_at' =>
                        $activation->sent_at,

                    'used_at' =>
                        $activation->used_at,

                    'completed_at' =>
                        $activation->completed_at,

                    'expires_at' =>
                        $activation->expires_at,

                    'failure_reason' =>
                        $activation->failure_reason,

                    'created_at' =>
                        $activation->created_at,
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

                'status' =>
                    $filters['status']
                    ?? null,

                'plan_id' =>
                    $filters['plan_id']
                    ?? null,

                'plan_name' =>
                    $selectedPlan?->name,

                'search' =>
                    $filters['search']
                    ?? null,
            ],

            'summary' => [

                'total_activations' =>
                    $totalActivations,

                'pending' =>
                    $pendingActivations,

                'processing' =>
                    $processingActivations,

                'activated' =>
                    $activated,

                'failed' =>
                    $failed,
            ],

            'activations_by_period' =>
                $activationsByPeriod,

            'activations_by_status' =>
                $activationsByStatus,

            'failed_activations' =>
                $failedActivations,

            'activations' =>
                $activations,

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

        return SubscriptionActivation::query()

            ->whereBetween(
                'created_at',
                [
                    $fromDate,
                    $toDate,
                ]
            )

            ->when(
                $filters['status']
                ?? null,

                fn ($query, $status) =>
                    $query->where(
                        'status',
                        $status
                    )
            )

            ->when(
                $filters['plan_id']
                ?? null,

                function (
                    $query,
                    $planId
                ) {

                    $query->whereHas(
                        'subscription',
                        fn ($query) =>
                            $query->where(
                                'plan_id',
                                $planId
                            )
                    );
                }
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
                                    'subscription.registrationUser',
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
                                    'subscription.tenant',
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
                                    'subscription.plan',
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
    }


    /*
    |--------------------------------------------------------------------------
    | Status Label
    |--------------------------------------------------------------------------
    */

    private function statusLabel(
        string $status
    ): string {

        return match ($status) {

            'pending' =>
                'Pending Activation',

            'processing' =>
                'Processing',

            'completed' =>
                'Activated',

            'failed' =>
                'Failed',

            default =>
                ucwords(
                    str_replace(
                        '_',
                        ' ',
                        $status
                    )
                ),
        };
    }
}