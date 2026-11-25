<?php

namespace App\ProjectAdmin\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListPaymentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = auth('admin-api')->user();

        return $admin
            && $admin->hasAdminPermission(
                'payments.view'
            );
    }

    public function rules(): array
    {
        return [
            'search' => [
                'nullable',
                'string',
                'max:190',
            ],

            'status' => [
                'nullable',
                Rule::in([
                    'pending',
                    'paid',
                    'failed',
                    'cancelled',
                    'refunded',
                ]),
            ],

            'payment_method' => [
                'nullable',
                Rule::in([
                    'visa',
                    'cash',
                    'bank_transfer',
                    'cliq',
                ]),
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ];
    }
}