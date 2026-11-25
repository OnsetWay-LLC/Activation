<?php

namespace App\ProjectAdmin\Requests\Quote;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListQuotesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = auth('admin-api')->user();

        return $admin
            && $admin->hasAdminPermission('quotes.view');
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
                    'approved',
                    'rejected',
                    'expired',
                ]),
            ],

            'billing_period' => [
                'nullable',
                Rule::in([
                    'monthly',
                    'quarterly',
                    'yearly',
                ]),
            ],

            'plan_id' => [
                'nullable',
                'integer',
                'exists:plans,id',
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