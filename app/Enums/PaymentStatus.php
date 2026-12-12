<?php

namespace App\Enums;

enum PaymentStatus: int
{
    case Unpaid = 0;   // غير مدفوع
    case Paid = 1;     // مدفوع (يؤكده صاحب المكتبة فقط)
    case Rejected = 2; // مرفوض: رفض صاحب المكتبة المرجع المرسل، ويمكن للمستعير إعادة الإرسال

    public function key(): string
    {
        return match ($this) {
            self::Unpaid => 'unpaid',
            self::Paid => 'paid',
            self::Rejected => 'rejected',
        };
    }
}
