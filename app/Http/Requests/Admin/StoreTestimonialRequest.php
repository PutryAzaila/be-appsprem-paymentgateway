<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTestimonialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reviewer_name' => ['required', 'string', 'max:100'],
            'rating'        => ['required', 'integer', 'min:1', 'max:5'],
            'content'       => ['required', 'string', 'min:10', 'max:1000'],
            'product_id'    => ['nullable', 'integer', 'exists:products,id'],
            'status'        => ['sometimes', Rule::in(['pending', 'approved', 'rejected', 'hidden'])],
            'is_featured'   => ['sometimes', 'boolean'],
        ];
    }
}
