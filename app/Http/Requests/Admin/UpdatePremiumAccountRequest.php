<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePremiumAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['sometimes', 'integer', 'exists:products,id'],
            'username'   => ['sometimes', 'string', 'max:150'],
            'password'   => ['sometimes', 'string', 'max:150'],
            'notes'      => ['nullable', 'string', 'max:500'],
            'status'     => ['sometimes', Rule::in(['available', 'reserved', 'sold'])],
        ];
    }
}
