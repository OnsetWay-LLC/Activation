<?php

namespace App\ProjectAdmin\Requests\Quote;

use Illuminate\Foundation\Http\FormRequest;

class ApproveQuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'final_price' => [
                'required',
                'numeric',
                'min:0.01',
            ],
        ];
    }
}