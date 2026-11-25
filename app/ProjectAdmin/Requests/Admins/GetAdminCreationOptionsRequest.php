<?php

namespace App\ProjectAdmin\Requests\Admins;

use Illuminate\Foundation\Http\FormRequest;

class GetAdminCreationOptionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }
}