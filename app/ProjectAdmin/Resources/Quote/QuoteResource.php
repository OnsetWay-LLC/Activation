<?php

namespace App\ProjectAdmin\Resources\Quote;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuoteResource extends JsonResource
{
    public function toArray(
        Request $request
    ): array {

        return [
            'id' => $this->id,

            'client' => [
                'id' =>
                    $this->registrationUser?->id,

                'name' =>
                    $this->registrationUser?->name,

                'email' =>
                    $this->registrationUser?->email,

                'phone' =>
                    $this->registrationUser?->phone,
            ],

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

            'pricing' => [
                'price_per_user' =>
                    $this->price_per_user,

                'price_per_branch' =>
                    $this->price_per_branch,

                'price_per_warehouse' =>
                    $this->price_per_warehouse,

                'base_price' =>
                    $this->base_price,

                'final_price' =>
                    $this->final_price,
            ],

            'status' =>
                $this->status,

            'approval' => [
                'approved_by' =>
                    $this->approvedBy?->id
                        ? [
                            'id' =>
                                $this->approvedBy->id,

                            'name' =>
                                $this->approvedBy->name,
                        ]
                        : null,

                'approved_at' =>
                    $this->approved_at,

                'rejected_by' =>
                    $this->rejectedBy?->id
                        ? [
                            'id' =>
                                $this->rejectedBy->id,

                            'name' =>
                                $this->rejectedBy->name,
                        ]
                        : null,

                'rejected_at' =>
                    $this->rejected_at,

                'rejection_reason' =>
                    $this->rejection_reason,
            ],

            'valid_until' =>
                $this->valid_until,

            'sent_at' =>
                $this->sent_at,

            'created_at' =>
                $this->created_at,

            'updated_at' =>
                $this->updated_at,
        ];
    }
}