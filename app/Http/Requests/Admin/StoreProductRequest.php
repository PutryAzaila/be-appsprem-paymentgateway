<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'             => ['required', 'string', 'max:150'],
            'slug'             => ['nullable', 'string', 'max:200', 'unique:products,slug'],
            'description'      => ['nullable', 'string', 'max:500'],
            'long_description' => ['nullable', 'string'],
            'price'            => ['required', 'numeric', 'min:0'],
            'image'            => ['nullable', 'string', 'max:500'],
            'category'         => ['nullable', 'string', 'max:100'],
            'is_active'        => ['sometimes', 'boolean'],
        ];
    }
}
