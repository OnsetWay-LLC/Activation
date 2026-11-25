<?php

namespace App\ProjectAdmin\Requests\Subscription;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListSubscriptionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = auth('admin-api')->user();

        return $admin
            && $admin->hasAdminPermission(
                'subscriptions.view'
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
                    'pending_activation',
                    'active',
                    'suspended',
                    'expired',
                    'cancelled',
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