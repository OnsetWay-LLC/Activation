<?php

namespace App\Portal\Resources\Quote;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuoteResource extends JsonResource
{
    public function toArray(
        Request $request
    ): array {

        return [
            'id' =>
                $this->id,

            'plan' => [
                'id' =>
                    $this->plan?->id,

                'name' =>
                    $this->plan?->name,
            ],

            'requested_users' =>
                $this->requested_users,

            'requested_branches' =>
                $this->requested_branches,

            'requested_warehouses' =>
                $this->requested_warehouses,

            'billing_period' =>
                $this->billing_period,

            'status' =>
                $this->status,

            'final_price' =>
                $this->final_price,

            'can_pay' =>
                $this->status === 'approved'
                && $this->final_price !== null,

            'valid_until' =>
                $this->valid_until,

            'rejection_reason' =>
                $this->status === 'rejected'
                    ? $this->rejection_reason
                    : null,

            'created_at' =>
                $this->created_at,
        ];
    }
}