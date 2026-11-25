<?php

namespace App\ProjectAdmin\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;

class VerifyPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = auth('admin-api')->user();

        return $admin
            && $admin->hasAdminPermission(
                'payments.verify'
            );
    }

    public function rules(): array
    {
        return [
            'transaction_reference' => [
                'nullable',
                'string',
                'max:190',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }
}