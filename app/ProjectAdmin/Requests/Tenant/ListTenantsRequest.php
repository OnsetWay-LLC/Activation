<?php

namespace App\ProjectAdmin\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListTenantsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = auth('admin-api')->user();

        return $admin
            && $admin->hasAdminPermission(
                'tenants.view'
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

            'product_id' => ['nullable', 'integer', 'min:1'],

            'status' => [
                'nullable',
                Rule::in([
                    'provisioning',
                    'active',
                    'failed',
                    'suspended',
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