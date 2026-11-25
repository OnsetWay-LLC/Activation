<?php

namespace App\ProjectAdmin\Requests\AuditLog;

use Illuminate\Foundation\Http\FormRequest;

class ListAuditLogsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => [
                'nullable',
                'string',
                'max:190',
            ],

            'admin_user_id' => [
                'nullable',
                'integer',
                'exists:admin_users,id',
            ],

            'action_key' => [
                'nullable',
                'string',
                'max:100',
            ],

            'entity_type' => [
                'nullable',
                'string',
                'max:100',
            ],

            'from_date' => [
                'nullable',
                'date',
            ],

            'to_date' => [
                'nullable',
                'date',
                'after_or_equal:from_date',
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