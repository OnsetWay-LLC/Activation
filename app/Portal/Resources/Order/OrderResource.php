<?php

namespace App\Portal\Resources\Order;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'plan' => [
                'id' => $this->plan_id,
                'name' => $this->plan?->name,
            ],

            'billing_period' => $this->billing_period,

            'limits' => [
                'users' => $this->user_limit,
                'branches' => $this->branch_limit,
                'warehouses' => $this->warehouse_limit,
            ],

            'unit_pricing' => [
                'price_per_user' => $this->price_per_user,
                'price_per_branch' => $this->price_per_branch,
                'price_per_warehouse' => $this->price_per_warehouse,
            ],

            'pricing' => [
                'base_price' => $this->base_price,

                'billing_discount_percent' =>
                    $this->billing_discount_percent,

                'billing_discount_amount' =>
                    $this->billing_discount_amount,

                'price_after_billing_discount' =>
                    $this->price_after_billing_discount,

                'additional_discount' => [
                    'type' =>
                        $this->additional_discount_type,

                    'value' =>
                        $this->additional_discount_value,

                    'amount' =>
                        $this->additional_discount_amount,
                ],

                'final_price' => $this->final_price,
            ],

            'status' => $this->status,

            'created_at' => $this->created_at,
        ];
    }
}