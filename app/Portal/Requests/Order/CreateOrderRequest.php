<?php

namespace App\Portal\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'plan_id' => [
                'required',
                'integer',
                'exists:plans,id',
            ],

            'billing_period' => [
                'required',
                'string',
                Rule::in([
                    'monthly',
                    'quarterly',
                    'yearly',
                ]),
            ],
        ];
    }
}