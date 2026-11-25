<?php

namespace App\Portal\Services\Plan;

use App\Models\Plan;
use App\Shared\Services\PlanPricingService;
use Illuminate\Database\Eloquent\Collection;

class PlanService
{
    public function __construct(
        private readonly PlanPricingService $pricingService
    ) {
    }


    /* خطط منتج واحد بس — موقع التسجيل دايماً على منتج. */
    public function getAll(int $productId): Collection
    {
        $plans = Plan::query()
            ->select([
                'id',
                'product_id',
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
            ])
            ->where('is_active', true)
            ->where('product_id', $productId)
            ->orderBy('id')
            ->get();

        foreach ($plans as $plan) {
            $this->attachPricing($plan);
        }

        return $plans;
    }


    public function getById(int $id): Plan
    {
        $plan = Plan::query()
            ->select([
                'id',
                'product_id',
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
                'is_active',
            ])
            ->where('is_active', true)
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->findOrFail($id);

        return $this->attachPricing($plan);
    }


    private function attachPricing(Plan $plan): Plan
    {
        $plan->setAttribute(
            'pricing',
            $this->pricingService->calculateAllPrices($plan)
        );

        return $plan;
    }
}