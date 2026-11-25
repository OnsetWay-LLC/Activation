<?php

namespace App\Portal\Requests\Quote;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateQuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('client-api')->check();
    }

    public function rules(): array
    {
        return [
            'plan_id' => [
                'required',
                'integer',
                'exists:plans,id',
            ],

            'requested_users' => [
                'required',
                'integer',
                'min:1',
                'max:100000',
            ],

            'requested_branches' => [
                'required',
                'integer',
                'min:1',
                'max:10000',
            ],

            /*
              min:0 لا min:1 — بعكس المستخدمين والفروع.

              كل صالون بياخد مستودعاً افتراضياً مع التجهيز خارج أي
              حدّ، فالصفر هون طلب صالح معناه «الافتراضي يكفيني»،
              مش حقل ناقص.

              و nullable عشان العملاء القدام اللي واجهتهم ما بتبعت
              الحقل ما ينكسروا بـ422 — بينقرأ صفراً في الخدمة.
            */
            'requested_warehouses' => [
                'nullable',
                'integer',
                'min:0',
                'max:10000',
            ],

            'billing_period' => [
                'required',
                Rule::in([
                    'monthly',
                    'quarterly',
                    'yearly',
                ]),
            ],
        ];
    }
}