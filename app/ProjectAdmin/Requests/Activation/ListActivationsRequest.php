<?php

namespace App\ProjectAdmin\Requests\Activation;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListActivationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = auth('admin-api')->user();

        return $admin
            && $admin->hasAdminPermission(
                'activations.view'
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
                    'not_generated',
                    'pending',
                    'processing',
                    'completed',
                    'failed',
                    'expired',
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