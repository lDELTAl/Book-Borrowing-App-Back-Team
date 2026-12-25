<?php

namespace App\Http\Requests\Book;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'author' => ['sometimes', 'required', 'string', 'max:255'],
            'category_id' => ['sometimes', 'required', 'integer', Rule::exists('categories', 'id')],
            'quantity' => ['sometimes', 'required', 'integer', 'min:0', 'max:1000000'],
            'price' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'description' => ['sometimes', 'required', 'string', 'max:5000'],
            'image_url' => ['sometimes', 'nullable', 'url', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.exists' => 'The selected category does not exist',
            'price.decimal' => 'The price may have at most 2 decimal places',
            'image_url.url' => 'The image URL is not valid',
        ];
    }
}
