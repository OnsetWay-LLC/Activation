<?php

namespace App\Portal\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ForgotPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /*
        | بلا exists: الرد واحد سواء كان البريد مسجّل أو لا، فقاعدة
        | exists كانت بتكشف الوجود عبر خطأ 422.
        */
        return [
            'email' => ['required', 'email', 'max:190'],
        ];
    }
}
