<?php

namespace App\ProjectAdmin\Services\Subscription;

use App\Models\Subscription;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SubscriptionService
{
    public function index(
        array $filters
    ): LengthAwarePaginator {

        return Subscription::query()

            ->with([
                'registrationUser',
                'plan',
                'order',
                'payment',
                'tenant',
            ])

            ->when(
                $filters['status'] ?? null,
                fn ($query, $status) =>
                    $query->where(
                        'status',
                        $status
                    )
            )

            ->when(
                $filters['billing_period'] ?? null,
                fn ($query, $billingPeriod) =>
                    $query->where(
                        'billing_period',
                        $billingPeriod
                    )
            )

            ->when(
                $filters['plan_id'] ?? null,
                fn ($query, $planId) =>
                    $query->where(
                        'plan_id',
                        $planId
                    )
            )

            ->when(
                $filters['search'] ?? null,
                function ($query, $search) {

                    $query->where(
                        function ($query) use ($search) {

                            if (is_numeric($search)) {
                                $query->orWhere(
                                    'id',
                                    (int) $search
                                );
                            }

                            $query->orWhereHas(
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
                                        )
                                        ->orWhere(
                                            'phone',
                                            'ilike',
                                            "%{$search}%"
                                        );
                                }
                            );

                            $query->orWhereHas(
                                'tenant',
                                function ($query) use ($search) {

                                    $query
                                        ->where(
                                            'code',
                                            'ilike',
                                            "%{$search}%"
                                        )
                                        ->orWhere(
                                            'business_name',
                                            'ilike',
                                            "%{$search}%"
                                        )
                                        ->orWhere(
                                            'database_name',
                                            'ilike',
                                            "%{$search}%"
                                        );
                                }
                            );
                        }
                    );
                }
            )

            ->latest()

            ->paginate(
                $filters['per_page'] ?? 10
            );
    }
}