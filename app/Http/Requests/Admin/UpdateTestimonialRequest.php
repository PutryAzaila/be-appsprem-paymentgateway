<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTestimonialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reviewer_name' => ['sometimes', 'string', 'max:100'],
            'rating'        => ['sometimes', 'integer', 'min:1', 'max:5'],
            'content'       => ['sometimes', 'string', 'min:10', 'max:1000'],
            'product_id'    => ['nullable', 'integer', 'exists:products,id'],
            'status'        => ['sometimes', Rule::in(['pending', 'approved', 'rejected', 'hidden'])],
            'is_featured'   => ['sometimes', 'boolean'],
        ];
    }
}
