<?php

namespace App\ProjectAdmin\Requests\Activation;

use Illuminate\Foundation\Http\FormRequest;

class SendActivationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = auth('admin-api')->user();

        return $admin
            && $admin->hasAdminPermission(
                'activations.send'
            );
    }

    public function rules(): array
    {
        return [];
    }
}