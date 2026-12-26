<?php

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// إنشاء طلبية: مجموعة كتب، ولكل كتاب كميته وموعد إرجاعه المستقل
// التحقق من توفر الكمية يتم في OrderService داخل نفس الـ Transaction، لأنه يحتاج قراءة المخزون
class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:50'],
            // distinct: يمنع تكرار الكتاب بنفس الطلبية (يطابق القيد unique(order_id, book_id) في القاعدة)
            // whereNull(deleted_at): الكتاب المحذوف (soft) لا يمكن استعارته
            'items.*.book_id' => [
                'required', 'integer', 'distinct',
                Rule::exists('books', 'id')->whereNull('deleted_at'),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
            // موعد الإرجاع لكل كتاب بصيغة 2027-01-10 ويجب أن يكون بعد اليوم
            'items.*.return_date' => ['required', 'date_format:Y-m-d', 'after:today'],
            'delivery_location' => ['required', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            // الافتراضي cash
            'payment_method' => ['nullable', Rule::in(['cash', 'sham_cash'])],
            // رمز التحويل: إلزامي مع sham_cash ويُتجاهل مع غيره
            'transaction_reference' => [
                'exclude_unless:payment_method,sham_cash',
                'required', 'string', 'max:100',
                Rule::unique('orders', 'transaction_reference'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'The order must contain at least one book',
            'items.min' => 'The order must contain at least one book',
            'items.*.book_id.exists' => 'One of the selected books does not exist',
            'items.*.book_id.distinct' => 'A book may appear only once in the same order',
            'items.*.quantity.min' => 'The quantity must be at least 1',
            'items.*.return_date.required' => 'A return date is required for every book',
            'items.*.return_date.date_format' => 'The return date must be in the format YYYY-MM-DD',
            'items.*.return_date.after' => 'The return date must be after today',
            'transaction_reference.required' => 'The transaction reference is required for sham_cash',
            'transaction_reference.unique' => 'This transaction reference has already been used',
            'payment_method.in' => 'The payment method must be cash or sham_cash',
        ];
    }
}
