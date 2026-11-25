<?php

namespace App\ProjectAdmin\Resources\Activation;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivationResource extends JsonResource
{
    public function toArray(
        Request $request
    ): array {

        $activation =
            $this->activation;

        $displayStatus =
            'not_generated';


        if ($activation) {

            $displayStatus =
                $activation->status;


            if (
                $activation->status === 'pending'
                && $activation->expires_at
                && $activation->expires_at->isPast()
            ) {
                $displayStatus =
                    'expired';
            }
        }


        return [
            'subscription_id' =>
                $this->id,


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



            'subscription' => [
                'status' =>
                    $this->status,

                'billing_period' =>
                    $this->billing_period,

                'user_limit' =>
                    $this->user_limit,

                'branch_limit' =>
                    $this->branch_limit,

                'warehouse_limit' =>
                    $this->warehouse_limit,

                'tenant_id' =>
                    $this->tenant_id,
            ],



            'activation' => [
                'id' =>
                    $activation?->id,

                'status' =>
                    $displayStatus,

                'expires_at' =>
                    $activation?->expires_at,

                'generated_at' =>
                    $activation?->generated_at,

                'sent_at' =>
                    $activation?->sent_at,

                'used_at' =>
                    $activation?->used_at,

                'completed_at' =>
                    $activation?->completed_at,

                'failure_reason' =>
                    $activation?->failure_reason,
            ],



            'actions' => [

                'can_generate' =>
                    $this->status === 'pending_activation'
                    && (
                        ! $activation
                        || in_array(
                            $displayStatus,
                            [
                                'pending',
                                'expired',
                                'failed',
                            ],
                            true
                        )
                    ),

                'can_send' =>
                    $this->status === 'pending_activation'
                    && $activation
                    && $displayStatus === 'pending',

            ],
        ];
    }
}