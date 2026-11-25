<?php

namespace App\ProjectAdmin\Requests\PaymentAccount;

use App\Models\PaymentAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/*
| نفس قواعد الإنشاء، مع فرق واحد مهم:
|
| required_if:method,... بتتحقق من قيمة method **في الطلب**. وفي
| PATCH جزئي ما بينبعت method، فالشرط ما بيتحقق أبداً وكل الحقول
| بتصير اختيارية — يعني PATCH بـ {"iban": ""} كان بيمسح آيبان حساب
| حوالة بلا اعتراض.
|
| prepareForValidation بتحقن الطريقة المحفوظة لما ما تنبعت، فالقواعد
| بتشتغل على الطريقة الحقيقية للسجل مش على غيابها.
*/
class UpdatePaymentAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('method')) {
            return;
        }

        $account = PaymentAccount::query()
            ->find($this->route('id'));

        if ($account) {
            $this->merge(['method' => $account->method]);
        }
    }

    public function rules(): array
    {
        return [
            'method' => ['required', 'string', Rule::in(PaymentAccount::METHODS)],

            'label' => ['sometimes', 'nullable', 'string', 'max:120'],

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

            'account_number' => ['sometimes', 'nullable', 'string', 'max:60'],
            'swift' => ['sometimes', 'nullable', 'string', 'max:20'],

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

            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
        ];
    }
}
