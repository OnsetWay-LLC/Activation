<?php

namespace App\ProjectAdmin\Requests\MailSetting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMailSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'host' => [
                'required',
                'string',
                'max:255',
            ],

            'port' => [
                'required',
                'integer',
                'min:1',
                'max:65535',
            ],

            'encryption' => [
                'required',
                Rule::in([
                    'tls',
                    'ssl',
                ]),
            ],

            'username' => [
                'required',
                'string',
                'max:255',
            ],

            // إذا ما أرسل password وقت update
            // بنحتفظ بالقديمة.
            'password' => [
                'sometimes',
                'nullable',
                'string',
                'max:1000',
            ],

            'from_address' => [
                'required',
                'email',
                'max:255',
            ],

            'from_name' => [
                'required',
                'string',
                'max:255',
            ],

            'is_active' => [
                'required',
                'boolean',
            ],
        ];
    }
}