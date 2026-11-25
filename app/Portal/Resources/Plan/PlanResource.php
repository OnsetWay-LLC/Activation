<?php

namespace App\Portal\Resources\Plan;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'name' => $this->name,

            'description' => $this->description,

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

            'pricing' => $this->pricing,
            'quote_enabled' =>
             $this->quote_enabled,
        ];
    }
}