<?php

namespace App\Http\Requests\Order;

use App\Enums\PaymentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// تغيير حالة الدفع (صاحب المكتبة فقط، يضمنه middleware admin في المسار)
class UpdatePaymentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'payment_status' => ['required', 'string', Rule::in(['unpaid', 'paid', 'rejected'])],
        ];
    }

    public function messages(): array
    {
        return [
            'payment_status.in' => 'The payment status must be one of: unpaid, paid, rejected',
        ];
    }

    public function targetPaymentStatus(): PaymentStatus
    {
        $key = $this->validated('payment_status');

        return collect(PaymentStatus::cases())->first(fn (PaymentStatus $case) => $case->key() === $key);
    }
}
