<?php

namespace App\ProjectAdmin\Requests\Report;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GeneratePaymentsReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from_date' => [
                'required',
                'date',
            ],

            'to_date' => [
                'required',
                'date',
                'after_or_equal:from_date',
            ],

            'group_by' => [
                'nullable',
                'in:day,month,year',
            ],

            'payment_status' => [
                'nullable',
                'string',
                'max:50',
            ],

            'payment_method' => [
                'nullable',
                'in:visa,cash,bank_transfer,cliq',
            ],

            'plan_id' => [
                'nullable',
                'integer',
                'exists:plans,id',
            ],

            'search' => [
                'nullable',
                'string',
                'max:190',
            ],

            /*
            | pdf (الافتراضي) أو json. بينقرأ في الكنترولر مش في
            | الخدمة — الخدمة بتاخد validated() وما إلها علاقة بشكل
            | المخرجات.
            */
            'format' => [
                'nullable',
                Rule::in([
                    'pdf',
                    'json',
                ]),
            ],
        ];
    }
}