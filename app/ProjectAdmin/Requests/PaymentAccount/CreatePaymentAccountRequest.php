<?php

namespace App\ProjectAdmin\Requests\PaymentAccount;

use App\Models\PaymentAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/*
| الحقول المطلوبة بتختلف حسب method — لهيك required_if مش required:
|
|   bank_transfer  البنك · اسم صاحب الحساب · IBAN
|   cliq           البنك · الاسم أو الرقم
|   cash           التعليمات (هي كل المحتوى — ما في حساب أصلاً)
|
| الباقي اختياري، وما بيظهر للعميل لما يكون فاضي.
*/
class CreatePaymentAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'method' => ['required', 'string', Rule::in(PaymentAccount::METHODS)],

            'label' => ['nullable', 'string', 'max:120'],

            'bank_name' => [
                'required_if:method,bank_transfer',
                'required_if:method,cliq',
                'nullable',
                'string',
                'max:120',
            ],

            'account_name' => [
                'required_if:method,bank_transfer',
                'nullable',
                'string',
                'max:150',
            ],

            'iban' => [
                'required_if:method,bank_transfer',
                'nullable',
                'string',
                'max:40',
            ],

            'account_number' => ['nullable', 'string', 'max:60'],
            'swift' => ['nullable', 'string', 'max:20'],

            'cliq_alias' => [
                'required_if:method,cliq',
                'nullable',
                'string',
                'max:100',
            ],

            'instructions' => [
                'required_if:method,cash',
                'nullable',
                'string',
                'max:2000',
            ],

            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }
}
