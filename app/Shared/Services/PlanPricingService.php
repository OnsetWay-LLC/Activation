<?php

namespace App\Shared\Services;

use App\Models\Plan;

class PlanPricingService
{
    public function calculateBaseMonthlyPrice(Plan $plan): string
    {
        $usersPrice = bcmul(////بنستخدمها لضرب رقمين عشريين بدقة عالية، بدل الضرب العادي اللي ممكن يطلعلك ارقام غلط binary calculator multiply
            (string) $plan->user_limit,
            (string) $plan->price_per_user,
            4
        );

        $branchesPrice = bcmul(
            (string) $plan->branch_limit,
            (string) $plan->price_per_branch,
            4
        );

        /*
          المستودعات حدّ مسعَّر زي الفروع واليوزرز بالضبط.

          القيم الافتراضية صفر في الـmigration، فالباقات القائمة
          بتضيف صفراً هون وسعرها ما بيتحرّك لحدّ ما الإدارة تحطّ
          سعراً فعلياً من شاشة الباقات.
        */
        $warehousesPrice = bcmul(
            (string) $plan->warehouse_limit,
            (string) $plan->price_per_warehouse,
            4
        );

        $basePrice = bcadd(////بنستخدمها لجمع رقمين عشريين بدقة عالية، بدل الجمع العادي اللي ممكن يطلعلك ارقام غلط binary calculator add
            $usersPrice,
            $branchesPrice,
            4
        );

        $basePrice = bcadd($basePrice, $warehousesPrice, 4);

        return $this->roundMoney($basePrice);
    }


    public function calculateMonthlyPrice(Plan $plan): string
    {
        return $this->calculatePeriodPrice(
            $plan,
            1,
            (string) $plan->monthly_discount_percent
        );
    }


    public function calculateQuarterlyPrice(Plan $plan): string
    {
        return $this->calculatePeriodPrice(
            $plan,
            3,
            (string) $plan->quarterly_discount_percent
        );
    }


    public function calculateYearlyPrice(Plan $plan): string
    {
        return $this->calculatePeriodPrice(
            $plan,
            12,
            (string) $plan->yearly_discount_percent
        );
    }


    public function calculateAllPrices(Plan $plan): array
    {
        return [
            'base_monthly_price' => $this->calculateBaseMonthlyPrice($plan),

            'monthly_price' => $this->calculateMonthlyPrice($plan),

            'quarterly_price' => $this->calculateQuarterlyPrice($plan),

            'yearly_price' => $this->calculateYearlyPrice($plan),
        ];
    }


    private function calculatePeriodPrice(
        Plan $plan,
        int $months,
        string $discountPercent
    ): string {
        $baseMonthlyPrice =
            $this->calculateBaseMonthlyPrice($plan);

        $periodPrice = bcmul(
            $baseMonthlyPrice,
            (string) $months,
            4
        );

        return $this->applyPercentageDiscount(
            $periodPrice,
            $discountPercent
        );
    }


    private function applyPercentageDiscount(
        string $price,
        string $discountPercent
    ): string {
        $discountRate = bcdiv(
            $discountPercent,
            '100',
            6
        );

        $discountAmount = bcmul(
            $price,
            $discountRate,
            4
        );

        $finalPrice = bcsub(
            $price,
            $discountAmount,
            4
        );

        return $this->roundMoney($finalPrice);
    }


    private function roundMoney(string $amount): string
    {
        return bcadd($amount, '0.005', 2);
    }
}