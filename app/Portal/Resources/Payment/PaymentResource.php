<?php

namespace App\Portal\Resources\Payment;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'order_id' => $this->order_id,

            'payment_method' => $this->payment_method,

            'payment_status' => $this->payment_status,

            'amount' => $this->amount,

            'transaction_reference' =>
                $this->transaction_reference,

            'payment_proof' =>
                $this->payment_proof,

            'paid_at' =>
                $this->paid_at,

            'verified_at' =>
                $this->verified_at,

            'created_at' =>
                $this->created_at,
        ];
    }
}