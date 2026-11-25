<?php

namespace App\ProjectAdmin\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;

class RejectPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = auth('admin-api')->user();

        return $admin
            && $admin->hasAdminPermission(
                'payments.reject'
            );
    }

    public function rules(): array
    {
        return [
            'reason' => [
                'required',
                'string',
                'max:1000',
            ],
        ];
    }
}