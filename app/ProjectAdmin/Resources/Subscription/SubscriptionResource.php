<?php

namespace App\ProjectAdmin\Resources\Subscription;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubscriptionResource extends JsonResource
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

            'order' => [
                'id' =>
                    $this->order?->id,

                'status' =>
                    $this->order?->status,

                'final_price' =>
                    $this->order?->final_price,
            ],

            'payment' => [
                'id' =>
                    $this->payment?->id,

                'method' =>
                    $this->payment?->payment_method,

                'status' =>
                    $this->payment?->payment_status,

                'amount' =>
                    $this->payment?->amount,

                'paid_at' =>
                    $this->payment?->paid_at,
            ],

            'tenant' => $this->tenant
                ? [
                    'id' =>
                        $this->tenant->id,

                    'code' =>
                        $this->tenant->code,

                    'business_name' =>
                        $this->tenant->business_name,

                    'database_name' =>
                        $this->tenant->database_name,

                    'status' =>
                        $this->tenant->status,
                ]
                : null,

            'billing_period' =>
                $this->billing_period,

            'limits' => [
                'users' =>
                    $this->user_limit,

                'branches' =>
                    $this->branch_limit,

                'warehouses' =>
                    $this->warehouse_limit,
            ],

            'status' =>
                $this->status,

            'starts_at' =>
                $this->starts_at,

            'expires_at' =>
                $this->expires_at,

            'last_renewed_at' =>
                $this->last_renewed_at,

            'created_at' =>
                $this->created_at,
        ];
    }
}