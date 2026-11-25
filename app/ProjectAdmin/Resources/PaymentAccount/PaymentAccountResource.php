<?php

namespace App\ProjectAdmin\Resources\PaymentAccount;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentAccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'method' => $this->method,
            'label' => $this->label,

            'bank_name' => $this->bank_name,
            'account_name' => $this->account_name,

            'iban' => $this->iban,
            'account_number' => $this->account_number,
            'swift' => $this->swift,

            'cliq_alias' => $this->cliq_alias,

            'instructions' => $this->instructions,

            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,

            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
        ];
    }
}
