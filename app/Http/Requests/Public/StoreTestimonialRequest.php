<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;

class StoreTestimonialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_code'    => ['nullable', 'string', 'exists:orders,order_code'],
            'reviewer_name' => ['required', 'string', 'max:100'],
            'rating'        => ['required', 'integer', 'min:1', 'max:5'],
            'content'       => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }
}
