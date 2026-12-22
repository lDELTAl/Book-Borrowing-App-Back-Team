<?php

namespace App\Http\Requests\Book;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// إضافة كتاب. فحص صلاحية المدير يتم في المسار (middleware admin)، فلا حاجة له هنا
// ملاحظة: لارافيل يقص الفراغات من كل النصوص تلقائياً (TrimStrings) ويحوّل النص الفارغ إلى null
class StoreBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // نفس العنوان مع نفس المؤلف مكرر (يطابق القيد unique(title, author) في قاعدة البيانات)
            'title' => [
                'required', 'string', 'max:255',
                Rule::unique('books', 'title')
                    ->where('author', $this->input('author'))
                    ->whereNull('deleted_at'),
            ],
            'author' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            // خانتان عشريتان على الأكثر، ويناسب decimal(12,2)
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'description' => ['required', 'string', 'max:5000'],
            'image_url' => ['nullable', 'url', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.unique' => 'A book with this title and author already exists',
            'category_id.exists' => 'The selected category does not exist',
            'price.decimal' => 'The price may have at most 2 decimal places',
            'image_url.url' => 'The image URL is not valid',
        ];
    }
}
