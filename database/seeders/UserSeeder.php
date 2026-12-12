<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    // حسابات تطوير فقط (تطابق أمثلة الفرونت). غيّر كلمات المرور قبل أي عرض أو تسليم
    public function run(): void
    {
        $this->upsert(['email' => 'admin@gmail.com'], [
            'name' => 'Library Admin',
            'password' => 'adminpass123',
            'role' => UserRole::Owner,
        ]);

        $this->upsert(['phone' => '0991234567'], [
            'name' => 'Mohammad Ali',
            'password' => 'password123',
            'university' => 'Damascus University',
            'role' => UserRole::Borrower,
        ]);
    }

    // forceFill لأن role غير قابل للتعبئة الجماعية. إعادة التشغيل لا تكرر الحساب
    private function upsert(array $key, array $attributes): void
    {
        $user = User::firstOrNew($key);
        $user->forceFill($attributes)->save();
    }
}
