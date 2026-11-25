<?php

namespace App\ProjectAdmin\Services\Tenant;

use App\Models\Payment;
use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TenantService
{
    /*
    |--------------------------------------------------------------------------
    | Get All Tenants
    |--------------------------------------------------------------------------
    */

    public function index(
        array $filters
    ): LengthAwarePaginator {

        return Tenant::query()

            ->with([
                'ownerRegistrationUser',
                'product:id,code,name',
            ])

            ->when(
                $filters['product_id'] ?? null,
                fn ($query, $productId) => $query->where('product_id', (int) $productId)
            )

            ->when(
                $filters['status'] ?? null,
                fn ($query, $status) =>
                    $query->where(
                        'status',
                        $status
                    )
            )

            ->when(
                $filters['search'] ?? null,
                function ($query, $search) {

                    $query->where(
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
                                )

                                ->orWhereHas(
                                    'ownerRegistrationUser',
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
                        }
                    );
                }
            )

            ->latest()

            ->paginate(
                $filters['per_page'] ?? 15
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Get One Tenant
    |--------------------------------------------------------------------------
    */

    public function show(
        string $id
    ): array {

        /*
        |--------------------------------------------------------------------------
        | Tenant - Central DB
        |--------------------------------------------------------------------------
        */

        $tenant = Tenant::query()
            ->with([
                'ownerRegistrationUser',
                'product',
            ])
            ->findOrFail($id);


        /*
        |--------------------------------------------------------------------------
        | Subscription + Plan
        |--------------------------------------------------------------------------
        */

        $subscription = Subscription::query()
            ->with([
                'plan',
                'payment.verifiedBy',
                'payment.rejectedBy',
            ])
            ->where(
                'tenant_id',
                $tenant->id
            )
            ->latest('id')
            ->first();


        /*
        |--------------------------------------------------------------------------
        | Payments
        |--------------------------------------------------------------------------
        */

        $payments = Payment::query()
            ->with([
                'verifiedBy',
                'rejectedBy',
            ])
            ->whereHas(
                'subscription',
                fn ($query) =>
                    $query->where(
                        'tenant_id',
                        $tenant->id
                    )
            )
            ->latest('id')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Response
        |--------------------------------------------------------------------------
        */

        return [

            /*
            |--------------------------------------------------------------------------
            | Tenant
            |--------------------------------------------------------------------------
            */

            'id' =>
                $tenant->id,

            'code' =>
                $tenant->code,

            'name' =>
                $tenant->business_name,

            'status' =>
                $tenant->status,


            /*
            |--------------------------------------------------------------------------
            | Owner
            |--------------------------------------------------------------------------
            */

            'owner' =>
                $tenant->ownerRegistrationUser
                    ? [
                        'id' =>
                            $tenant->ownerRegistrationUser->id,

                        'name' =>
                            $tenant->ownerRegistrationUser->name,

                        'email' =>
                            $tenant->ownerRegistrationUser->email,

                        'phone' =>
                            $tenant->ownerRegistrationUser->phone,
                    ]
                    : null,


            /*
            |--------------------------------------------------------------------------
            | Subscription
            |--------------------------------------------------------------------------
            */

            'subscription' =>
                $subscription
                    ? [
                        'id' =>
                            $subscription->id,

                        'billing_period' =>
                            $subscription->billing_period,

                        'status' =>
                            $subscription->status,

                        'user_limit' =>
                            $subscription->user_limit,

                        'branch_limit' =>
                            $subscription->branch_limit,

                        'starts_at' =>
                            $subscription->starts_at
                                ?->toISOString(),

                        'expires_at' =>
                            $subscription->expires_at
                                ?->toISOString(),

                        'last_renewed_at' =>
                            $subscription->last_renewed_at
                                ?->toISOString(),

                        'warehouse_limit' =>
                            $subscription->warehouse_limit,

                        /* تخفيض مستنّي آخر الفترة المدفوعة + سجل التجديدات. */
                        'pending_change' =>
                            $subscription->pending_order_id
                                ? [
                                    'plan' => \App\Models\Plan::query()->whereKey(\App\Models\Order::query()->whereKey($subscription->pending_order_id)->value('plan_id'))->value('name'),
                                    'effective_at' => $subscription->pending_effective_at?->toISOString(),
                                ]
                                : null,

                        'history' =>
                            \App\Models\SubscriptionLog::query()->where('subscription_id', $subscription->id)->orderByDesc('id')->limit(20)->get()
                                ->map(fn ($l) => [
                                    'action' => $l->action_type, 'from_plan_id' => $l->from_plan_id, 'to_plan_id' => $l->to_plan_id,
                                    'from_plan' => $l->from_plan_id ? \App\Models\Plan::query()->whereKey($l->from_plan_id)->value('name') : null,
                                    'to_plan' => $l->to_plan_id ? \App\Models\Plan::query()->whereKey($l->to_plan_id)->value('name') : null,
                                    'new_limits' => $l->new_limits, 'deactivated' => $l->deactivated,
                                    'effective_at' => $l->effective_at?->toISOString(), 'at' => $l->created_at?->toISOString(),
                                ])->all(),
                    ]
                    : null,


            /*
            |--------------------------------------------------------------------------
            | Plan
            |--------------------------------------------------------------------------
            */

            'plan' =>
                $subscription?->plan
                    ? [
                        'id' =>
                            $subscription->plan->id,

                        'name' =>
                            $subscription->plan->name,

                        'user_limit' =>
                            $subscription->plan->user_limit,

                        'branch_limit' =>
                            $subscription->plan->branch_limit,

                        'price_per_user' =>
                            $subscription->plan->price_per_user,

                        'price_per_branch' =>
                            $subscription->plan->price_per_branch,

                        'quote_enabled' =>
                            $subscription->plan->quote_enabled,

                        'is_active' =>
                            $subscription->plan->is_active,
                    ]
                    : null,


            'product' => $tenant->product ? [
                'id' => $tenant->product->id,
                'code' => $tenant->product->code,
                'name' => $tenant->product->name,
            ] : null,

            'external_ref' => $tenant->external_ref,


            /*
            |--------------------------------------------------------------------------
            | Lifecycle
            |--------------------------------------------------------------------------
            */

            'lifecycle' => [

                'activated_at' =>
                    $tenant->activated_at
                        ?->toISOString(),

                'setup_completed_at' =>
                    $tenant->setup_completed_at
                        ?->toISOString(),

                'provisioning_started_at' =>
                    $tenant->provisioning_started_at
                        ?->toISOString(),

                'provisioning_completed_at' =>
                    $tenant->provisioning_completed_at
                        ?->toISOString(),
            ],
        ];
    }


}