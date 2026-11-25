<?php

namespace App\ProjectAdmin\Requests\Plans;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            /* كل خطة تابعة لمنتج واحد (فعّال وقت الإنشاء). */
            'product_id' => ['sometimes', 'required', 'integer', \Illuminate\Validation\Rule::exists('products', 'id')->whereNull('deleted_at')],
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                Rule::unique('plans', 'name')
                    ->ignore($this->route('id')),
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
                'max:500',
            ],

            'user_limit' => [
                'sometimes',
                'required',
                'integer',
                'min:1',
            ],

            'branch_limit' => [
                'sometimes',
                'required',
                'integer',
                'min:0',
            ],

            'warehouse_limit' => [
                'sometimes',
                'required',
                'integer',
                'min:0',
            ],

            'price_per_user' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
                'decimal:0,2',
            ],

            'price_per_branch' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
                'decimal:0,2',
            ],

            'price_per_warehouse' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
                'decimal:0,2',
            ],

            'monthly_discount_percent' => [
                'sometimes',
                'required',
                'numeric',
                'between:0,100',
                'decimal:0,2',
            ],

            'quarterly_discount_percent' => [
                'sometimes',
                'required',
                'numeric',
                'between:0,100',
                'decimal:0,2',
            ],

            'yearly_discount_percent' => [
                'sometimes',
                'required',
                'numeric',
                'between:0,100',
                'decimal:0,2',
            ],

            'max_additional_discount_percent' => [
                'sometimes',
                'required',
                'numeric',
                'between:0,100',
                'decimal:0,2',
            ],
  'quote_enabled' => [
    'sometimes',
    'boolean',
],
            'is_active' => [
                'sometimes',
                'required',
                'boolean',
            ],
        ];
    }
}