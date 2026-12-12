<?php

namespace App\Enums;

// نخزن الرمز فقط، والنص يُركَّب حسب اللغة (عربي/إنكليزي)
enum NotificationType: int
{
    case NewOrder = 0;            // لصاحب المكتبة: طلب استعارة جديد
    case ReturnReminder3Days = 1; // للمستعير: باقي 3 أيام
    case ReturnReminder1Day = 2;  // للمستعير: باقي يوم
    case ReturnOverdue = 3;       // للمستعير: تجاوز موعد الإرجاع

    // مفتاح الترجمة الداخلي (لتركيب النص حسب اللغة)
    public function key(): string
    {
        return match ($this) {
            self::NewOrder => 'new_order',
            self::ReturnReminder3Days => 'return_reminder_3_days',
            self::ReturnReminder1Day => 'return_reminder_1_day',
            self::ReturnOverdue => 'return_overdue',
        };
    }

    // النوع الذي يراه الفرونت: نوعان فقط حسب الاتفاق (order_new / return_reminder)
    public function apiType(): string
    {
        return match ($this) {
            self::NewOrder => 'order_new',
            self::ReturnReminder3Days,
            self::ReturnReminder1Day,
            self::ReturnOverdue => 'return_reminder',
        };
    }
}
