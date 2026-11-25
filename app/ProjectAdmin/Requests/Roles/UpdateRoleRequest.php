<?php

namespace App\ProjectAdmin\Requests\Roles;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:100',
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
                'max:500',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],

            'permissions' => [
                'sometimes',
                'array',
                'min:1',
            ],

            'permissions.*' => [
                'required',
                'string',
                'exists:admin_permissions,key',
            ],
        ];
    }
}