<?php

namespace App\Enums;

// الدفع شكلي بالمشروع: نخزن الطريقة والمرجع فقط، بلا أي بيانات بطاقات
// طريقة جديدة لاحقاً = حالة جديدة هنا + تعديل قيد CHECK في migration الطلبيات
enum PaymentMethod: int
{
    case Cash = 0;     // نقداً عند التسليم
    case ShamCash = 1; // شام كاش (كانت Online): المرجع يُخزَّن في orders.transaction_reference

    public function key(): string
    {
        return match ($this) {
            self::Cash => 'cash',
            self::ShamCash => 'sham_cash',
        };
    }
}
