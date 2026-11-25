<?php

namespace App\ProjectAdmin\Services\Plans;

use App\Models\Plan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use App\Shared\Services\AuditLogService;
use App\Shared\Services\PlanPricingService;
use Illuminate\Support\Facades\DB;

class PlanService
{
    public function __construct(
        private readonly PlanPricingService $planPricingService,
        private readonly AuditLogService $auditLogService
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Get All Active / Normal Plans
    |--------------------------------------------------------------------------
    */

    public function getAll(?int $productId = null): LengthAwarePaginator
    {
        $this->ensurePermission('plans.view');

        $plans = Plan::query()
            ->with('product:id,code,name')
            ->when($productId, fn ($q) => $q->where('product_id', $productId))
            ->latest()
            ->paginate(20);

        $plans->getCollection()->transform(function (Plan $plan) {
            return $this->attachPricing($plan);
        });

        return $plans;
    }

    /*
    |--------------------------------------------------------------------------
    | Get Deleted Plans
    |--------------------------------------------------------------------------
    */

    public function getTrashed(): LengthAwarePaginator
    {
        $this->ensurePermission('plans.view');

        $plans = Plan::onlyTrashed()
            ->latest('deleted_at')
            ->paginate(20);

        $plans->getCollection()->transform(function (Plan $plan) {
            return $this->attachPricing($plan);
        });

        return $plans;
    }

    /*
    |--------------------------------------------------------------------------
    | Get One Plan
    |--------------------------------------------------------------------------
    */

    public function getById(int $id): Plan
    {
        $this->ensurePermission('plans.view');

        $plan = Plan::query()
            ->findOrFail($id);

        return $this->attachPricing($plan);
    }

    /*
    |--------------------------------------------------------------------------
    | Create Plan
    |--------------------------------------------------------------------------
    */

    public function create(array $data): Plan
    {
        $this->ensurePermission('plans.create');

        $admin = auth('admin-api')->user();

        return DB::transaction(function () use ($data, $admin) {

            $plan = Plan::create([
                'product_id' => (int) $data['product_id'],
                'name' => trim($data['name']),

                'description' =>
                    $data['description'] ?? null,

                'user_limit' =>
                    $data['user_limit'],

                'branch_limit' =>
                    $data['branch_limit'],

                'warehouse_limit' =>
                    $data['warehouse_limit'],

                'price_per_user' =>
                    $data['price_per_user'],

                'price_per_branch' =>
                    $data['price_per_branch'],

                'price_per_warehouse' =>
                    $data['price_per_warehouse'],

                'monthly_discount_percent' =>
                    $data['monthly_discount_percent'],

                'quarterly_discount_percent' =>
                    $data['quarterly_discount_percent'],

                'yearly_discount_percent' =>
                    $data['yearly_discount_percent'],

                'max_additional_discount_percent' =>
                    $data['max_additional_discount_percent'],

                    'quote_enabled' =>
    $data['quote_enabled'] ?? false,

                'is_active' =>
                    $data['is_active'],

                'created_by' =>
                    $admin->id,

                'updated_by' =>
                    $admin->id,
            ]);

            $this->auditLogService->log(
                actionKey: 'plans.created',
                entityType: 'plan',
                entityId: $plan->id,
                oldValues: null,
                newValues: [
                    'name' =>
                        $plan->name,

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

                    'quote_enabled' =>
                        $plan->quote_enabled,

                    'is_active' =>
                        $plan->is_active,
                ]
            );

            return $this->attachPricing($plan);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Update Plan
    |--------------------------------------------------------------------------
    */

    public function update(
        int $id,
        array $data
    ): Plan {
        $this->ensurePermission('plans.update');

        $admin = auth('admin-api')->user();

        $plan = Plan::query()
            ->findOrFail($id);

        return DB::transaction(function () use (
            $plan,
            $data,
            $admin
        ) {

            if (array_key_exists('name', $data)) {
                $data['name'] = trim($data['name']);
            }

            $data['updated_by'] = $admin->id;

            $auditableFields = [
                'name',
                'description',
                'user_limit',
                'branch_limit',
                'warehouse_limit',
                'price_per_user',
                'price_per_branch',
                'price_per_warehouse',
                'monthly_discount_percent',
                'quarterly_discount_percent',
                'yearly_discount_percent',
                'max_additional_discount_percent',
                'quote_enabled',
                'is_active',
            ];

            $changedFields = array_values(
                array_intersect(
                    $auditableFields,
                    array_keys($data)
                )
            );

            $oldValues = [
                'name' =>
                    $plan->name,
            ];

            foreach ($changedFields as $field) {
                $oldValues[$field] =
                    $plan->getAttribute($field);
            }

            $plan->update($data);

            $plan->refresh();

            $newValues = [
                'name' =>
                    $plan->name,
            ];

            foreach ($changedFields as $field) {
                $newValues[$field] =
                    $plan->getAttribute($field);
            }

            $this->auditLogService->log(
                actionKey: 'plans.updated',
                entityType: 'plan',
                entityId: $plan->id,
                oldValues: $oldValues,
                newValues: $newValues
            );

            return $this->attachPricing($plan);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Soft Delete Plan
    |--------------------------------------------------------------------------
    */

    public function delete(int $id): void
    {
        $this->ensurePermission('plans.delete');

        $plan = Plan::query()
            ->findOrFail($id);

        $oldValues = [
            'name' =>
                $plan->name,

            'is_active' =>
                $plan->is_active,

            'deleted_at' =>
                $plan->deleted_at,
        ];

        $plan->delete();

        $this->auditLogService->log(
            actionKey: 'plans.deleted',
            entityType: 'plan',
            entityId: $plan->id,
            oldValues: $oldValues,
            newValues: null
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Restore Soft Deleted Plan
    |--------------------------------------------------------------------------
    */

    public function restore(int $id): Plan
    {
        $this->ensurePermission('plans.update');

        $admin = auth('admin-api')->user();

        $plan = Plan::onlyTrashed()
            ->findOrFail($id);

        return DB::transaction(function () use (
            $plan,
            $admin
        ) {

            $oldValues = [
                'name' =>
                    $plan->name,

                'deleted_at' =>
                    $plan->deleted_at,
            ];

            $plan->restore();

            $plan->update([
                'updated_by' => $admin->id,
            ]);

            $plan->refresh();

            $this->auditLogService->log(
                actionKey: 'plans.restored',
                entityType: 'plan',
                entityId: $plan->id,
                oldValues: $oldValues,
                newValues: [
                    'name' =>
                        $plan->name,

                    'deleted_at' =>
                        $plan->deleted_at,
                ]
            );

            return $this->attachPricing($plan);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Attach Calculated Prices
    |--------------------------------------------------------------------------
    */

    private function attachPricing(Plan $plan): Plan
    {
        $plan->loadMissing('product:id,code,name');

        $plan->setAttribute(
            'pricing',
            $this->planPricingService
                ->calculateAllPrices($plan)
        );

        return $plan;
    }

    /*
    |--------------------------------------------------------------------------
    | Permission Check
    |--------------------------------------------------------------------------
    */

    private function ensurePermission(
        string $permission
    ): void {
        $admin = auth('admin-api')->user();

        if (! $admin) {
            abort(401, 'Unauthenticated.');
        }

        if ($admin->role_key === 'super_admin') {
            return;
        }

        if (! $admin->hasAdminPermission($permission)) {
            abort(
                403,
                'You do not have permission to perform this action.'
            );
        }
    }
}