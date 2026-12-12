<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100); // غير فريد: قد يتشابه اسمان
            // الفرونت يسجّل برقم هاتف أو بإيميل، فكلاهما nullable.
            // نص وليس رقماً حتى لا يضيع الصفر. الوحدية تقارن نصوصاً،
            // لذلك يجب توحيد صيغة الرقم قبل التخزين والمقارنة.
            // الوحدية لا تمنع تكرار NULL (NULL = NULL تعطي UNKNOWN)، ولذلك قيد CHECK أدناه.
            // انتبه: النص الفارغ '' ليس NULL، يجب تحويله إلى null في الـ API قبل التخزين
            $table->string('phone', 20)->nullable()->unique();
            $table->string('email', 100)->nullable()->unique();
            // يرسلها الفرونت عند التسجيل، وتظهر في البروفايل. nullable لحساب صاحب المكتبة
            $table->string('university', 100)->nullable();
            $table->string('password'); // نخزن الـ hash فقط
            // 0 = مستعير (reader)، 1 = صاحب مكتبة (admin) (App\Enums\UserRole)
            $table->unsignedTinyInteger('role')->default(0);
            $table->timestamps();
        });

        DB::statement('ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN (0, 1))');
        // لا يُقبل حساب بلا هاتف وبلا إيميل: لن يستطيع الدخول ولا التواصل معه
        DB::statement('ALTER TABLE users ADD CONSTRAINT users_contact_check CHECK (phone IS NOT NULL OR email IS NOT NULL)');
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
