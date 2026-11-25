<?php

namespace App\ProjectAdmin\Services\Report;

use App\Models\Payment;
use App\Models\Plan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class RevenueReportService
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

        $totalRevenue = (float) (
            clone $baseQuery
        )->sum(
            'payments.amount'
        );

        $successfulPayments = (
            clone $baseQuery
        )->count(
            'payments.id'
        );

        $averagePayment = (float) (
            (
                clone $baseQuery
            )->avg(
                'payments.amount'
            ) ?? 0
        );

        $highestPayment = (float) (
            (
                clone $baseQuery
            )->max(
                'payments.amount'
            ) ?? 0
        );


        /*
        |--------------------------------------------------------------------------
        | Revenue By Period
        |--------------------------------------------------------------------------
        */

        $dateUnit = match ($groupBy) {
            'day' => 'day',
            'year' => 'year',
            default => 'month',
        };

        $revenueByPeriod = (
            clone $baseQuery
        )
            ->selectRaw(
                "DATE_TRUNC('{$dateUnit}', payments.paid_at) AS period"
            )
            ->selectRaw(
                'COUNT(payments.id) AS payments_count'
            )
            ->selectRaw(
                'SUM(payments.amount) AS revenue'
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
                            $period->format('d M Y'),

                        'year' =>
                            $period->format('Y'),

                        default =>
                            $period->format('M Y'),
                    },

                    'payments_count' =>
                        (int) $row->payments_count,

                    'revenue' =>
                        (float) $row->revenue,
                ];
            });


        /*
        |--------------------------------------------------------------------------
        | Revenue By Payment Method
        |--------------------------------------------------------------------------
        */

        $revenueByPaymentMethod = (
            clone $baseQuery
        )
            ->select(
                'payments.payment_method'
            )
            ->selectRaw(
                'COUNT(payments.id) AS payments_count'
            )
            ->selectRaw(
                'SUM(payments.amount) AS revenue'
            )
            ->groupBy(
                'payments.payment_method'
            )
            ->orderByDesc(
                'revenue'
            )
            ->get()
            ->map(
                fn ($row) => [
                    'payment_method' =>
                        $row->payment_method,

                    'payments_count' =>
                        (int) $row->payments_count,

                    'revenue' =>
                        (float) $row->revenue,
                ]
            );


        /*
        |--------------------------------------------------------------------------
        | Revenue By Plan
        |--------------------------------------------------------------------------
        */

        $revenueByPlan = (
            clone $baseQuery
        )
            ->selectRaw(
                "COALESCE(plans.name, 'Unassigned') AS plan_name"
            )
            ->selectRaw(
                'COUNT(payments.id) AS payments_count'
            )
            ->selectRaw(
                'SUM(payments.amount) AS revenue'
            )
            ->groupBy(
                'plans.id',
                'plans.name'
            )
            ->orderByDesc(
                'revenue'
            )
            ->get()
            ->map(
                fn ($row) => [
                    'plan_name' =>
                        $row->plan_name,

                    'payments_count' =>
                        (int) $row->payments_count,

                    'revenue' =>
                        (float) $row->revenue,
                ]
            );


        /*
        |--------------------------------------------------------------------------
        | Payment Details
        |--------------------------------------------------------------------------
        */

        $payments = (
            clone $baseQuery
        )
            ->select([
                'payments.id',

                'payments.payment_method',

                'payments.payment_status',

                'payments.amount',

                'payments.transaction_reference',

                'payments.gateway_transaction_id',

                'payments.paid_at',

                'registration_users.name as client_name',

                'registration_users.email as client_email',

                'plans.name as plan_name',

                'admin_users.name as verified_by_name',
            ])
            ->orderBy(
                'payments.paid_at'
            )
            ->get();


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
        | Response Data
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

                'payment_method' =>
                    $filters['payment_method']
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

                'total_revenue' =>
                    $totalRevenue,

                'successful_payments' =>
                    $successfulPayments,

                'average_payment' =>
                    $averagePayment,

                'highest_payment' =>
                    $highestPayment,
            ],

            'revenue_by_period' =>
                $revenueByPeriod,

            'revenue_by_payment_method' =>
                $revenueByPaymentMethod,

            'revenue_by_plan' =>
                $revenueByPlan,

            'payments' =>
                $payments,

            'generated_at' =>
                now(),
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Base Revenue Query
    |--------------------------------------------------------------------------
    */

    private function baseQuery(
        array $filters,
        Carbon $fromDate,
        Carbon $toDate
    ): Builder {

        return Payment::query()

            /*
            |--------------------------------------------------------------------------
            | Subscription
            |--------------------------------------------------------------------------
            */

            ->leftJoin(
                'subscriptions',
                'subscriptions.payment_id',
                '=',
                'payments.id'
            )


            /*
            |--------------------------------------------------------------------------
            | Client
            |--------------------------------------------------------------------------
            */

            ->leftJoin(
                'registration_users',
                'registration_users.id',
                '=',
                'subscriptions.registration_user_id'
            )


            /*
            |--------------------------------------------------------------------------
            | Plan
            |--------------------------------------------------------------------------
            */

            ->leftJoin(
                'plans',
                'plans.id',
                '=',
                'subscriptions.plan_id'
            )


            /*
            |--------------------------------------------------------------------------
            | Verified By Admin
            |--------------------------------------------------------------------------
            */

            ->leftJoin(
                'admin_users',
                'admin_users.id',
                '=',
                'payments.verified_by'
            )


            /*
            |--------------------------------------------------------------------------
            | Paid Payments Only
            |--------------------------------------------------------------------------
            */

            ->where(
                'payments.payment_status',
                'paid'
            )

            ->whereNotNull(
                'payments.paid_at'
            )


            /*
            |--------------------------------------------------------------------------
            | Date Range
            |--------------------------------------------------------------------------
            */

            ->whereBetween(
                'payments.paid_at',
                [
                    $fromDate,
                    $toDate,
                ]
            )


            /*
            |--------------------------------------------------------------------------
            | Payment Method Filter
            |--------------------------------------------------------------------------
            */

            ->when(
                $filters['payment_method']
                ?? null,

                fn ($query, $paymentMethod) =>
                    $query->where(
                        'payments.payment_method',
                        $paymentMethod
                    )
            )


            /*
            |--------------------------------------------------------------------------
            | Plan Filter
            |--------------------------------------------------------------------------
            */

            ->when(
                $filters['plan_id']
                ?? null,

                fn ($query, $planId) =>
                    $query->where(
                        'subscriptions.plan_id',
                        $planId
                    )
            )


            /*
            |--------------------------------------------------------------------------
            | Search
            |--------------------------------------------------------------------------
            */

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
                                ->where(
                                    'registration_users.name',
                                    'ilike',
                                    "%{$search}%"
                                )

                                ->orWhere(
                                    'registration_users.email',
                                    'ilike',
                                    "%{$search}%"
                                )

                                ->orWhere(
                                    'payments.transaction_reference',
                                    'ilike',
                                    "%{$search}%"
                                )

                                ->orWhere(
                                    'payments.gateway_transaction_id',
                                    'ilike',
                                    "%{$search}%"
                                );
                        }
                    );
                }
            );
    }
}