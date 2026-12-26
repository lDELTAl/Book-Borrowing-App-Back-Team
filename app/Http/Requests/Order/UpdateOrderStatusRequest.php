<?php

namespace App\Http\Requests\Order;

use App\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// تغيير حالة الطلبية (يستخدمه المستعير والمالك). هنا نتحقق من الشكل فقط
// أما من يحق له أي انتقال، وهل الانتقال مسموح، فمنطق عمل يعيش في OrderService
class UpdateOrderStatusRequest extends FormRequest
{
    private const ALLOWED = ['preparing', 'sent', 'received', 'cancelled', 'returned'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(self::ALLOWED)],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'The status must be one of: preparing, sent, received, cancelled, returned',
        ];
    }

    // يحوّل النص القادم من الفرونت (sent) إلى الـ Enum (OrderStatus::Shipped)
    public function targetStatus(): OrderStatus
    {
        $key = $this->validated('status');

        return collect(OrderStatus::cases())->first(fn (OrderStatus $case) => $case->key() === $key);
    }
}
