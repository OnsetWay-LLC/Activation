<?php

namespace App\ProjectAdmin\Resources\Payment;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $manualMethod = in_array(
            $this->payment_method,
            [
                'cash',
                'bank_transfer',
                'cliq',
            ],
            true
        );

        return [
            'id' => $this->id,

            'client' => [
                'id' =>
                    $this->order?->registrationUser?->id,

                'type' => 'initial_subscription',

                'name' =>
                    $this->order?->registrationUser?->name,

                'email' =>
                    $this->order?->registrationUser?->email,

                'phone' =>
                    $this->order?->registrationUser?->phone,
            ],

            'order' => [
                'id' =>
                    $this->order?->id,

                'status' =>
                    $this->order?->status,

                'billing_period' =>
                    $this->order?->billing_period,

                'final_price' =>
                    $this->order?->final_price,

                /* تجديد صالون قائم: ترقية/تخفيض/نفس الخطة — التحقق بيمدّد نفس الاشتراك. */
                'order_type' =>
                    $this->order?->order_type ?? 'new',

                'change_type' =>
                    $this->order?->change_type,

                'tenant' =>
                    $this->order?->tenant_id
                        ? \App\Models\Tenant::query()->whereKey($this->order->tenant_id)->first(['id', 'code'])?->only(['id', 'code'])
                        : null,

                'previous_plan' =>
                    $this->order?->previous_plan_id
                        ? \App\Models\Plan::query()->whereKey($this->order->previous_plan_id)->value('name')
                        : null,
            ],

            'plan' => [
                'id' =>
                    $this->order?->plan?->id,

                'name' =>
                    $this->order?->plan?->name,
            ],

            'payment_method' =>
                $this->payment_method,

            'payment_status' =>
                $this->payment_status,

            'amount' =>
                $this->amount,

            'transaction_reference' =>
                $this->transaction_reference,

            'gateway_transaction_id' =>
                $this->gateway_transaction_id,

            'payment_proof' =>
                $this->payment_proof,

            'notes' =>
                $this->notes,

            'paid_at' =>
                $this->paid_at,

            'verified_by' =>
                $this->verified_by,

            'verified_at' =>
                $this->verified_at,

            'rejected_by' =>
                $this->rejected_by,

            'rejected_at' =>
                $this->rejected_at,

            'rejection_reason' =>
                $this->rejection_reason,

            'actions' => [
                'can_verify' =>
                    $manualMethod
                    && $this->payment_status === 'pending',

                'can_reject' =>
                    $manualMethod
                    && $this->payment_status === 'pending',
            ],

            'created_at' =>
                $this->created_at,

            'updated_at' =>
                $this->updated_at,
        ];
    }
}