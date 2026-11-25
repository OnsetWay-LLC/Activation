<?php

namespace App\ProjectAdmin\Services\Dashboard;

use App\Models\Payment;
use App\Models\RegistrationUser;
use App\Models\Subscription;
use App\Models\SubscriptionActivation;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function overview(): array
    {
        return [
            'summary' => $this->summary(),

            'subscription_status' =>
                $this->subscriptionStatus(),

            'tenants_overview' =>
                $this->tenantsOverview(),

            'revenue_overview' =>
                $this->revenueOverview(),

            'recent_activities' =>
                $this->recentActivities(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Summary Cards
    |--------------------------------------------------------------------------
    */

    private function summary(): array
    {
        return [
            'tenants' => [
                'total' =>
                    Tenant::query()->count(),

                'growth_percent' =>
                    $this->countGrowth(
                        Tenant::class,
                        'created_at'
                    ),
            ],

            'registration_users' => [
                'total' =>
                    RegistrationUser::query()->count(),

                'growth_percent' =>
                    $this->countGrowth(
                        RegistrationUser::class,
                        'created_at'
                    ),
            ],

            'payments' => [
                'total_revenue' =>
                    $this->formatMoney(
                        Payment::query()
                            ->where(
                                'payment_status',
                                'paid'
                            )
                            ->sum('amount')
                    ),

                'growth_percent' =>
                    $this->paymentGrowth(),
            ],

            'active_subscriptions' => [
                'total' =>
                    Subscription::query()
                        ->where(
                            'status',
                            'active'
                        )
                        ->count(),

                'growth_percent' =>
                    $this->subscriptionGrowth(),
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Subscription Status
    |--------------------------------------------------------------------------
    |
    | Expiring soon = expires within next 30 days.
    |
    */

    private function subscriptionStatus(): array
    {
        $active = Subscription::query()
            ->where(
                'status',
                'active'
            )
            ->where(function ($query) {
                $query
                    ->whereNull('expires_at')
                    ->orWhere(
                        'expires_at',
                        '>',
                        now()->addDays(30)
                    );
            })
            ->count();

        $expiringSoon = Subscription::query()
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
                    now(),
                    now()->addDays(30),
                ]
            )
            ->count();

        $expired = Subscription::query()
            ->where(function ($query) {
                $query
                    ->where(
                        'status',
                        'expired'
                    )
                    ->orWhere(function ($query) {
                        $query
                            ->whereNotNull(
                                'expires_at'
                            )
                            ->where(
                                'expires_at',
                                '<',
                                now()
                            );
                    });
            })
            ->count();

        return [
            'total' =>
                $active
                + $expiringSoon
                + $expired,

            'active' =>
                $active,

            'expiring_soon' =>
                $expiringSoon,

            'expired' =>
                $expired,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Tenants Overview
    |--------------------------------------------------------------------------
    */

    private function tenantsOverview(): array
    {
        $statuses = Tenant::query()
            ->select(
                'status',
                DB::raw('COUNT(*) AS total')
            )
            ->groupBy('status')
            ->pluck(
                'total',
                'status'
            );

        return [
            'total' =>
                Tenant::query()->count(),

            'active' =>
                (int) (
                    $statuses['active']
                    ?? 0
                ),

            'provisioning' =>
                (int) (
                    $statuses['provisioning']
                    ?? 0
                ),

            'suspended' =>
                (int) (
                    $statuses['suspended']
                    ?? 0
                ),

            'failed' =>
                (int) (
                    $statuses['failed']
                    ?? 0
                ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Revenue - Last 6 Months
    |--------------------------------------------------------------------------
    */

    private function revenueOverview(): array
    {
        $start = now()
            ->startOfMonth()
            ->subMonths(5);

        $rows = Payment::query()
            ->where(
                'payment_status',
                'paid'
            )
            ->whereNotNull(
                'paid_at'
            )
            ->where(
                'paid_at',
                '>=',
                $start
            )
            ->selectRaw(
                "TO_CHAR(paid_at, 'YYYY-MM') AS month_key"
            )
            ->selectRaw(
                'SUM(amount) AS revenue'
            )
            ->groupByRaw(
                "TO_CHAR(paid_at, 'YYYY-MM')"
            )
            ->orderByRaw(
                "TO_CHAR(paid_at, 'YYYY-MM')"
            )
            ->get()
            ->keyBy(
                'month_key'
            );

        $data = [];

        for ($i = 0; $i < 6; $i++) {

            $date = $start
                ->copy()
                ->addMonths($i);

            $monthKey =
                $date->format('Y-m');

            $revenue =
                $rows->get(
                    $monthKey
                )?->revenue
                ?? 0;

            $data[] = [
                'month' =>
                    $date->format('M'),

                'month_key' =>
                    $monthKey,

                'revenue' =>
                    $this->formatMoney(
                        $revenue
                    ),
            ];
        }

        return [
            'period' =>
                'last_6_months',

            'data' =>
                $data,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Recent Activities
    |--------------------------------------------------------------------------
    */

    private function recentActivities(): array
    {
        $activities = collect();

        /*
        |--------------------------------------------------------------------------
        | New Registrations
        |--------------------------------------------------------------------------
        */

        RegistrationUser::query()
            ->latest(
                'created_at'
            )
            ->limit(5)
            ->get()
            ->each(
                function (
                    RegistrationUser $user
                ) use ($activities) {

                    $activities->push([
                        'type' =>
                            'registration_created',

                        'reference_id' =>
                            $user->id,

                        'title' =>
                            'New client registered',

                        'description' =>
                            $user->name
                            ?? $user->email,

                        'occurred_at' =>
                            $user->created_at,
                    ]);
                }
            );

        /*
        |--------------------------------------------------------------------------
        | Payments
        |--------------------------------------------------------------------------
        */

        Payment::query()
            ->with([
                'order.registrationUser',
            ])
            ->where(
                'payment_status',
                'paid'
            )
            ->whereNotNull(
                'paid_at'
            )
            ->latest(
                'paid_at'
            )
            ->limit(5)
            ->get()
            ->each(
                function (
                    Payment $payment
                ) use ($activities) {

                    $clientName =
                        $payment
                            ->order
                            ?->registrationUser
                            ?->name;

                    $activities->push([
                        'type' =>
                            'payment_received',

                        'reference_id' =>
                            $payment->id,

                        'title' =>
                            'Payment received',

                        'description' =>
                            $clientName
                                ? $this->formatMoney(
                                    $payment->amount
                                )
                                . ' from '
                                . $clientName

                                : $this->formatMoney(
                                    $payment->amount
                                ),

                        'occurred_at' =>
                            $payment->paid_at,
                    ]);
                }
            );

        /*
        |--------------------------------------------------------------------------
        | Activation Completed
        |--------------------------------------------------------------------------
        */

        SubscriptionActivation::query()
            ->with([
                'subscription.registrationUser',
            ])
            ->where(
                'status',
                'completed'
            )
            ->whereNotNull(
                'completed_at'
            )
            ->latest(
                'completed_at'
            )
            ->limit(5)
            ->get()
            ->each(
                function (
                    SubscriptionActivation $activation
                ) use ($activities) {

                    $clientName =
                        $activation
                            ->subscription
                            ?->registrationUser
                            ?->name;

                    $activities->push([
                        'type' =>
                            'activation_completed',

                        'reference_id' =>
                            $activation->id,

                        'title' =>
                            'Activation completed',

                        'description' =>
                            $clientName
                            ?? (
                                'Subscription #'
                                . $activation
                                    ->subscription_id
                            ),

                        'occurred_at' =>
                            $activation
                                ->completed_at,
                    ]);
                }
            );

        /*
        |--------------------------------------------------------------------------
        | Subscription Renewal
        |--------------------------------------------------------------------------
        */

        Subscription::query()
            ->with([
                'registrationUser',
                'plan',
            ])
            ->whereNotNull(
                'last_renewed_at'
            )
            ->latest(
                'last_renewed_at'
            )
            ->limit(5)
            ->get()
            ->each(
                function (
                    Subscription $subscription
                ) use ($activities) {

                    $description =
                        $subscription
                            ->registrationUser
                            ?->name
                        ?? (
                            'Subscription #'
                            . $subscription->id
                        );

                    if (
                        $subscription
                            ->plan
                            ?->name
                    ) {
                        $description .=
                            ' - '
                            . $subscription
                                ->plan
                                ->name;
                    }

                    $activities->push([
                        'type' =>
                            'subscription_renewed',

                        'reference_id' =>
                            $subscription->id,

                        'title' =>
                            'Subscription renewed',

                        'description' =>
                            $description,

                        'occurred_at' =>
                            $subscription
                                ->last_renewed_at,
                    ]);
                }
            );

        return $activities
            ->sortByDesc(
                'occurred_at'
            )
            ->take(8)
            ->values()
            ->all();
    }

    /*
    |--------------------------------------------------------------------------
    | Entity Count Growth
    |--------------------------------------------------------------------------
    |
    | Current month compared with previous month.
    |
    */

    private function countGrowth(
        string $model,
        string $column
    ): ?float {

        $currentMonthStart =
            now()->copy()->startOfMonth();

        $currentMonthEnd =
            now()->copy()->endOfMonth();

        $previousMonth =
            now()->copy()->subMonthNoOverflow();

        $previousMonthStart =
            $previousMonth
                ->copy()
                ->startOfMonth();

        $previousMonthEnd =
            $previousMonth
                ->copy()
                ->endOfMonth();

        $current = $model::query()
            ->whereBetween(
                $column,
                [
                    $currentMonthStart,
                    $currentMonthEnd,
                ]
            )
            ->count();

        $previous = $model::query()
            ->whereBetween(
                $column,
                [
                    $previousMonthStart,
                    $previousMonthEnd,
                ]
            )
            ->count();

        return $this->growth(
            $current,
            $previous
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Growth
    |--------------------------------------------------------------------------
    */

    private function paymentGrowth(): ?float
    {
        $currentMonthStart =
            now()->copy()->startOfMonth();

        $currentMonthEnd =
            now()->copy()->endOfMonth();

        $previousMonth =
            now()->copy()->subMonthNoOverflow();

        $previousMonthStart =
            $previousMonth
                ->copy()
                ->startOfMonth();

        $previousMonthEnd =
            $previousMonth
                ->copy()
                ->endOfMonth();

        $current = Payment::query()
            ->where(
                'payment_status',
                'paid'
            )
            ->whereBetween(
                'paid_at',
                [
                    $currentMonthStart,
                    $currentMonthEnd,
                ]
            )
            ->sum(
                'amount'
            );

        $previous = Payment::query()
            ->where(
                'payment_status',
                'paid'
            )
            ->whereBetween(
                'paid_at',
                [
                    $previousMonthStart,
                    $previousMonthEnd,
                ]
            )
            ->sum(
                'amount'
            );

        return $this->growth(
            (float) $current,
            (float) $previous
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Subscription Growth
    |--------------------------------------------------------------------------
    */

    private function subscriptionGrowth(): ?float
    {
        $currentMonthStart =
            now()->copy()->startOfMonth();

        $currentMonthEnd =
            now()->copy()->endOfMonth();

        $previousMonth =
            now()->copy()->subMonthNoOverflow();

        $previousMonthStart =
            $previousMonth
                ->copy()
                ->startOfMonth();

        $previousMonthEnd =
            $previousMonth
                ->copy()
                ->endOfMonth();

        $current = Subscription::query()
            ->whereNotNull(
                'starts_at'
            )
            ->whereBetween(
                'starts_at',
                [
                    $currentMonthStart,
                    $currentMonthEnd,
                ]
            )
            ->count();

        $previous = Subscription::query()
            ->whereNotNull(
                'starts_at'
            )
            ->whereBetween(
                'starts_at',
                [
                    $previousMonthStart,
                    $previousMonthEnd,
                ]
            )
            ->count();

        return $this->growth(
            $current,
            $previous
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Growth %
    |--------------------------------------------------------------------------
    */

    private function growth(
        float|int $current,
        float|int $previous
    ): ?float {

        if (
            (float) $previous
            === 0.0
        ) {
            return (float) $current
                === 0.0
                ? 0.0
                : null;
        }

        return round(
            (
                (
                    $current
                    - $previous
                )
                / $previous
            )
            * 100,
            2
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Money Format
    |--------------------------------------------------------------------------
    */

    private function formatMoney(
        mixed $amount
    ): string {
        return number_format(
            (float) $amount,
            2,
            '.',
            ''
        );
    }
}