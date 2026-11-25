<?php

namespace App\ProjectAdmin\Requests\Admins;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAdminRequest extends FormRequest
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
                'max:150',
            ],

            'email' => [
                'sometimes',
                'required',
                'email',
                'max:190',
                Rule::unique('admin_users', 'email')
                    ->ignore($this->route('id')),
            ],

            'role_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:admin_roles,id',
            ],

            'status' => [
                'sometimes',
                'required',
                'in:active,inactive',
            ],

            'permissions' => [
                'sometimes',
                'array',
            ],

            'permissions.*' => [
                'string',
                'exists:admin_permissions,key',
            ],
        ];
    }
}