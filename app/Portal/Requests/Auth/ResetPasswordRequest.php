<?php

namespace App\Portal\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /*
        | نفس قواعد كلمة المرور في CreateRegistrationRequest — لو
        | اختلفت، المستخدم بيقدر يعيد تعيين كلمة أضعف من اللي
        | قبلها القيد عند التسجيل.
        */
        return [
            'email' => ['required', 'email', 'max:190'],

            'token' => ['required', 'string'],

            'password' => [
                'required',
                'confirmed',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
        ];
    }
}
