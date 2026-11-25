<?php

namespace App\ProjectAdmin\Requests\Activation;

use Illuminate\Foundation\Http\FormRequest;

class GenerateActivationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = auth('admin-api')->user();

        return $admin
            && $admin->hasAdminPermission(
                'activations.generate'
            );
    }

    public function rules(): array
    {
        return [];
    }
}