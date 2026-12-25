<?php

namespace App\Http\Requests\Order;

use App\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// تحقق من معاملات قائمة طلبات المالك: ?status=sent&page=1&limit=20
class IndexOrdersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', 'string', Rule::in(array_map(fn (OrderStatus $s) => $s->key(), OrderStatus::cases()))],
            'page' => ['nullable', 'integer', 'min:1'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'The selected status is not valid',
            'limit.max' => 'The limit may not be greater than 100',
        ];
    }

    public function statusFilter(): ?OrderStatus
    {
        $key = $this->validated('status');

        return $key === null
            ? null
            : collect(OrderStatus::cases())->first(fn (OrderStatus $case) => $case->key() === $key);
    }
}
