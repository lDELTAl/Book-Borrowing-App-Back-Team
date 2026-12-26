<?php

namespace App\Enums;

// حالات الطلبية. الـ API يرجع key() وليس الرقم
// القيم 0..4 حالات الطلب الحالية، و5 تعني إعادة الكتاب للمكتبة
enum OrderStatus: int
{
    case Preparing = 0;       // قيد التحضير (الحالة الابتدائية للطلبية الجديدة)
    case Shipped = 1;         // تم الإرسال (يُخصم المخزون عند الوصول لها)
    case Received = 2;        // مستلمة
    case Cancelled = 3;       // ملغاة (مقترح: مسموحة فقط من قيد التحضير)
    case PendingApproval = 4; // بانتظار الموافقة
    case Returned = 5;        // أُعيد الكتاب للمكتبة

    public function key(): string
    {
        return match ($this) {
            self::Preparing => 'preparing',
            self::Shipped => 'sent', // الفرونت يستخدم sent وليس shipped
            self::Received => 'received',
            self::Cancelled => 'cancelled',
            self::PendingApproval => 'pending_approval',
            self::Returned => 'returned',
        };
    }
}
