<?php

namespace App\ProjectAdmin\Requests\Report;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateActivationsReportRequest extends FormRequest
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

            'status' => [
                'nullable',
                'in:pending,processing,completed,failed',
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