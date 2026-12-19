<?php

namespace App\Http\Requests\Book;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// تحقق من معاملات الرابط (?category=...&page=...&limit=...). المعاملات الأخرى (مثل search) يضيفها شريكك هنا
class IndexBooksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category' => ['nullable', 'string', 'max:100', Rule::exists('categories', 'name')],
            'page' => ['nullable', 'integer', 'min:1'],
            // حد أقصى 100 حتى لا يطلب أحدهم كل الكتب دفعة واحدة
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'category.exists' => 'The selected category does not exist',
            'limit.max' => 'The limit may not be greater than 100',
        ];
    }
}
