<?php

namespace App\ProjectAdmin\Requests\Quote;

use Illuminate\Foundation\Http\FormRequest;

class RejectQuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rejection_reason' => [
                'required',
                'string',
                'max:1000',
            ],
        ];
    }
}