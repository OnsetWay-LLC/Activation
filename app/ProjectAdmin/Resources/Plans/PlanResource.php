<?php

namespace App\ProjectAdmin\Resources\Plans;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product' => $this->relationLoaded('product') && $this->product ? ['id' => $this->product->id, 'code' => $this->product->code, 'name' => $this->product->name] : null,

            'name' => $this->name,
            'description' => $this->description,

            'user_limit' => $this->user_limit,
            'branch_limit' => $this->branch_limit,
            'warehouse_limit' => $this->warehouse_limit,

            'price_per_user' => $this->price_per_user,
            'price_per_branch' => $this->price_per_branch,
            'price_per_warehouse' => $this->price_per_warehouse,

            'monthly_discount_percent' =>
                $this->monthly_discount_percent,

            'quarterly_discount_percent' =>
                $this->quarterly_discount_percent,

            'yearly_discount_percent' =>
                $this->yearly_discount_percent,

            'max_additional_discount_percent' =>
                $this->max_additional_discount_percent,
              'quote_enabled' =>
             $this->quote_enabled,
            'is_active' => $this->is_active,

            'pricing' => $this->pricing ?? null,

            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            'deleted_at' => $this->deleted_at,
        ];
    }
}