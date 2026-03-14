<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'             => ['sometimes', 'string', 'max:150'],
            'slug'             => ['sometimes', 'string', 'max:200', Rule::unique('products', 'slug')->ignore($this->route('product'))],
            'description'      => ['nullable', 'string', 'max:500'],
            'long_description' => ['nullable', 'string'],
            'price'            => ['sometimes', 'numeric', 'min:0'],
            'image'            => ['nullable', 'string', 'max:500'],
            'category'         => ['nullable', 'string', 'max:100'],
            'is_active'        => ['sometimes', 'boolean'],
        ];
    }
}
