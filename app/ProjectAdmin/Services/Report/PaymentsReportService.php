<?php

namespace App\ProjectAdmin\Services\Report;

use App\Models\Payment;
use App\Models\Plan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class PaymentsReportService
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
        | Summary - Counts
        |--------------------------------------------------------------------------
        */

        $totalPayments = (
            clone $baseQuery
        )->count(
            'payments.id'
        );

        $paidPayments = (
            clone $baseQuery
        )
            ->where(
                'payments.payment_status',
                'paid'
            )
            ->count(
                'payments.id'
            );

        $pendingPaymentsCount = (
            clone $baseQuery
        )
            ->where(
                'payments.payment_status',
                'pending'
            )
            ->count(
                'payments.id'
            );

        $rejectedPaymentsCount = (
            clone $baseQuery
        )
            ->where(
                'payments.payment_status',
                'rejected'
            )
            ->count(
                'payments.id'
            );


        /*
        |--------------------------------------------------------------------------
        | Summary - Amounts
        |--------------------------------------------------------------------------
        */

        $totalAmount = (float) (
            (
                clone $baseQuery
            )->sum(
                'payments.amount'
            )
        );

        $paidAmount = (float) (
            (
                clone $baseQuery
            )
                ->where(
                    'payments.payment_status',
                    'paid'
                )
                ->sum(
                    'payments.amount'
                )
        );

        $pendingAmount = (float) (
            (
                clone $baseQuery
            )
                ->where(
                    'payments.payment_status',
                    'pending'
                )
                ->sum(
                    'payments.amount'
                )
        );

        $rejectedAmount = (float) (
            (
                clone $baseQuery
            )
                ->where(
                    'payments.payment_status',
                    'rejected'
                )
                ->sum(
                    'payments.amount'
                )
        );


        /*
        |--------------------------------------------------------------------------
        | Payments By Period
        |--------------------------------------------------------------------------
        */

        $dateUnit = match ($groupBy) {
            'day' => 'day',
            'year' => 'year',
            default => 'month',
        };

        $paymentsByPeriod = (
            clone $baseQuery
        )
            ->selectRaw(
                "DATE_TRUNC('{$dateUnit}', payments.created_at) AS period"
            )
            ->selectRaw(
                'COUNT(payments.id) AS payments_count'
            )
            ->selectRaw(
                'SUM(payments.amount) AS total_amount'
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

                    'payments_count' =>
                        (int) $row->payments_count,

                    'total_amount' =>
                        (float) $row->total_amount,
                ];
            });


        /*
        |--------------------------------------------------------------------------
        | Payments By Status
        |--------------------------------------------------------------------------
        */

        $paymentsByStatus = (
            clone $baseQuery
        )
            ->select(
                'payments.payment_status'
            )
            ->selectRaw(
                'COUNT(payments.id) AS payments_count'
            )
            ->selectRaw(
                'SUM(payments.amount) AS total_amount'
            )
            ->groupBy(
                'payments.payment_status'
            )
            ->orderByDesc(
                'payments_count'
            )
            ->get()
            ->map(
                fn ($row) => [
                    'payment_status' =>
                        $row->payment_status,

                    'payments_count' =>
                        (int) $row->payments_count,

                    'total_amount' =>
                        (float) $row->total_amount,
                ]
            );


        /*
        |--------------------------------------------------------------------------
        | Payments By Method
        |--------------------------------------------------------------------------
        */

        $paymentsByMethod = (
            clone $baseQuery
        )
            ->select(
                'payments.payment_method'
            )
            ->selectRaw(
                'COUNT(payments.id) AS payments_count'
            )
            ->selectRaw(
                'SUM(payments.amount) AS total_amount'
            )
            ->groupBy(
                'payments.payment_method'
            )
            ->orderByDesc(
                'payments_count'
            )
            ->get()
            ->map(
                fn ($row) => [
                    'payment_method' =>
                        $row->payment_method,

                    'payments_count' =>
                        (int) $row->payments_count,

                    'total_amount' =>
                        (float) $row->total_amount,
                ]
            );


        /*
        |--------------------------------------------------------------------------
        | Payments By Plan
        |--------------------------------------------------------------------------
        */

        $paymentsByPlan = (
            clone $baseQuery
        )
            ->selectRaw(
                "COALESCE(plans.name, 'Unassigned') AS plan_name"
            )
            ->selectRaw(
                'COUNT(payments.id) AS payments_count'
            )
            ->selectRaw(
                'SUM(payments.amount) AS total_amount'
            )
            ->groupBy(
                'plans.id',
                'plans.name'
            )
            ->orderByDesc(
                'payments_count'
            )
            ->get()
            ->map(
                fn ($row) => [
                    'plan_name' =>
                        $row->plan_name,

                    'payments_count' =>
                        (int) $row->payments_count,

                    'total_amount' =>
                        (float) $row->total_amount,
                ]
            );


        /*
        |--------------------------------------------------------------------------
        | Pending Payments
        |--------------------------------------------------------------------------
        */

        $pendingPayments = (
            clone $baseQuery
        )
            ->where(
                'payments.payment_status',
                'pending'
            )
            ->select(
                $this->detailsColumns()
            )
            ->orderByDesc(
                'payments.created_at'
            )
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Rejected Payments
        |--------------------------------------------------------------------------
        */

        $rejectedPayments = (
            clone $baseQuery
        )
            ->where(
                'payments.payment_status',
                'rejected'
            )
            ->select(
                $this->detailsColumns()
            )
            ->orderByDesc(
                'payments.rejected_at'
            )
            ->get();


        /*
        |--------------------------------------------------------------------------
        | All Payment Details
        |--------------------------------------------------------------------------
        */

        $payments = (
            clone $baseQuery
        )
            ->select(
                $this->detailsColumns()
            )
            ->orderByDesc(
                'payments.created_at'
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

                'payment_status' =>
                    $filters['payment_status']
                    ?? null,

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

                'total_payments' =>
                    $totalPayments,

                'paid_payments' =>
                    $paidPayments,

                'pending_payments' =>
                    $pendingPaymentsCount,

                'rejected_payments' =>
                    $rejectedPaymentsCount,

                'total_amount' =>
                    $totalAmount,

                'paid_amount' =>
                    $paidAmount,

                'pending_amount' =>
                    $pendingAmount,

                'rejected_amount' =>
                    $rejectedAmount,
            ],

            'payments_by_period' =>
                $paymentsByPeriod,

            'payments_by_status' =>
                $paymentsByStatus,

            'payments_by_method' =>
                $paymentsByMethod,

            'payments_by_plan' =>
                $paymentsByPlan,

            'pending_payments' =>
                $pendingPayments,

            'rejected_payments' =>
                $rejectedPayments,

            'payments' =>
                $payments,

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
            | Verified Admin
            |--------------------------------------------------------------------------
            */

            ->leftJoin(
                'admin_users as verified_admins',
                'verified_admins.id',
                '=',
                'payments.verified_by'
            )


            /*
            |--------------------------------------------------------------------------
            | Rejected Admin
            |--------------------------------------------------------------------------
            */

            ->leftJoin(
                'admin_users as rejected_admins',
                'rejected_admins.id',
                '=',
                'payments.rejected_by'
            )


            /*
            |--------------------------------------------------------------------------
            | Date Range
            |--------------------------------------------------------------------------
            */

            ->whereBetween(
                'payments.created_at',
                [
                    $fromDate,
                    $toDate,
                ]
            )


            /*
            |--------------------------------------------------------------------------
            | Status Filter
            |--------------------------------------------------------------------------
            */

            ->when(
                $filters['payment_status']
                ?? null,

                fn ($query, $status) =>
                    $query->where(
                        'payments.payment_status',
                        $status
                    )
            )


            /*
            |--------------------------------------------------------------------------
            | Method Filter
            |--------------------------------------------------------------------------
            */

            ->when(
                $filters['payment_method']
                ?? null,

                fn ($query, $method) =>
                    $query->where(
                        'payments.payment_method',
                        $method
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


    /*
    |--------------------------------------------------------------------------
    | Details Columns
    |--------------------------------------------------------------------------
    */

    private function detailsColumns(): array
    {
        return [
            'payments.id',

            'payments.order_id',

            'payments.payment_method',

            'payments.payment_status',

            'payments.amount',

            'payments.transaction_reference',

            'payments.gateway_transaction_id',

            'payments.created_at',

            'payments.paid_at',

            'payments.verified_at',

            'payments.rejected_at',

            'payments.rejection_reason',

            'registration_users.name as client_name',

            'registration_users.email as client_email',

            'plans.name as plan_name',

            'verified_admins.name as verified_by_name',

            'rejected_admins.name as rejected_by_name',
        ];
    }
}