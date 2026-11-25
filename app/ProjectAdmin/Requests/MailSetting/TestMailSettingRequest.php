<?php

namespace App\ProjectAdmin\Requests\MailSetting;

use Illuminate\Foundation\Http\FormRequest;

class TestMailSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'email',
                'max:255',
            ],
        ];
    }
}