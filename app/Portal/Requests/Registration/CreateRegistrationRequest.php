<?php

namespace App\Portal\Requests\Registration;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class CreateRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            /* كود المنتج اللي العميل بيسجّل عليه (موقع التسجيل بيبعته). */
            'product' => [
                'required',
                'string',
                \Illuminate\Validation\Rule::exists('products', 'code')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'name' => [
                'required',
                'string',
                'max:150',
            ],
 'business_name' => [
                'required',
                'string',
                'max:150',
            ],
            'address' => [
                'required',
                'string',
                'max:255',
            ],


            'email' => [
                'required',
                'email',
                'max:190',
                'unique:registration_users,email',
            ],

            'phone' => [
                'required',
                'string',
                'max:30',
            ],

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