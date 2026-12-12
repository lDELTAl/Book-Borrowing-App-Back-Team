<?php

namespace App\Enums;

// حالات الطلبية. الـ API يرجع key() وليس الرقم
// القيم 0..2 هي حالات المشروع الأساسية، و3..4 أضيفت لطلب الفرونت
enum OrderStatus: int
{
    case Preparing = 0;       // قيد التحضير (الحالة الابتدائية للطلبية الجديدة)
    case Shipped = 1;         // تم الإرسال (يُخصم المخزون عند الوصول لها)
    case Received = 2;        // مستلمة
    case Cancelled = 3;       // ملغاة (مقترح: مسموحة فقط من قيد التحضير)
    case PendingApproval = 4; // بانتظار الموافقة (معناها ودورها بالدورة لم يُحسما بعد مع الفرونت)

    public function key(): string
    {
        return match ($this) {
            self::Preparing => 'preparing',
            self::Shipped => 'sent', // الفرونت يستخدم sent وليس shipped
            self::Received => 'received',
            self::Cancelled => 'cancelled',
            self::PendingApproval => 'pending_approval',
        };
    }
}
