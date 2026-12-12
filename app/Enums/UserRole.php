<?php

namespace App\Enums;

// مصدر وحيد لتعريف الأدوار: يستخدمه الجميع بدل أرقام مكتوبة بالكود
enum UserRole: int
{
    case Borrower = 0; // مستعير
    case Owner = 1;    // صاحب مكتبة

    // الـ API يرجع هذه الأسماء كما اتفقنا مع الفرونت (reader / admin)
    // الأسماء الداخلية للحالات لم تتغير، فقط ما يخرج للتطبيق
    public function key(): string
    {
        return match ($this) {
            self::Borrower => 'reader',
            self::Owner => 'admin',
        };
    }
}
