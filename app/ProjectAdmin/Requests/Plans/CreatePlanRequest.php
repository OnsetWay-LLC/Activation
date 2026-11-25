<?php

namespace App\ProjectAdmin\Requests\Plans;

use Illuminate\Foundation\Http\FormRequest;

class CreatePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            /* كل خطة تابعة لمنتج واحد (فعّال وقت الإنشاء). */
            'product_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('products', 'id')->whereNull('deleted_at')],
            'name' => [
                'required',
                'string',
                'max:100',
                'unique:plans,name',
            ],

            'description' => [
                'nullable',
                'string',
                'max:500',
            ],

            'user_limit' => [
                'required',
                'integer',
                'min:1',
            ],

            'branch_limit' => [
                'required',
                'integer',
                'min:0',
            ],

            'warehouse_limit' => [
                'required',
                'integer',
                'min:0',
            ],

            'price_per_user' => [
                'required',
                'numeric',
                'min:0',
                'decimal:0,2',
            ],

            'price_per_branch' => [
                'required',
                'numeric',
                'min:0',
                'decimal:0,2',
            ],

            'price_per_warehouse' => [
                'required',
                'numeric',
                'min:0',
                'decimal:0,2',
            ],

            'monthly_discount_percent' => [
                'required',
                'numeric',
                'between:0,100',
                'decimal:0,2',
            ],

            'quarterly_discount_percent' => [
                'required',
                'numeric',
                'between:0,100',
                'decimal:0,2',
            ],

            'yearly_discount_percent' => [
                'required',
                'numeric',
                'between:0,100',
                'decimal:0,2',
            ],

            'max_additional_discount_percent' => [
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
                'required',
                'boolean',
            ],
        ]; //sometimes معناها: بالـEdit مش لازم تبعتي كل الحقول، فقط اللي بدك تعدليه
    }
}