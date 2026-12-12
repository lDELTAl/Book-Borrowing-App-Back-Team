<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->unsignedBigInteger('category_id');
            $table->string('author', 255);
            // unsigned يمنع القيمة السالبة، فلا حاجة لقيد CHECK إضافي
            $table->unsignedInteger('quantity')->default(0);
            // decimal وليس float لتجنب أخطاء التقريب المالية
            $table->decimal('price', 12, 2);
            $table->text('description')->nullable(); // التحقق من وجوده يتم بالـ API
            // اختياري حسب الفرونت. نخزن الرابط فقط
            $table->string('image_url', 2048)->nullable();
            $table->timestamps();
            // Soft Delete: الكتاب المحذوف يختفي من القوائم ويبقى سجل الاستعارة سليماً
            $table->softDeletes();

            // النسخ المتعددة تُدار بالكمية وليس بأسطر مكررة
            // انتبه: الكتاب المحذوف يحتفظ بهذا القيد، فإعادة إضافته تتم باستعادة الصف (restore) لا بإنشاء جديد
            $table->unique(['title', 'author']);
            $table->index('author'); // البحث بالمؤلف (مذكور بمقدمة الملف)
            // لا فهرس منفصل على title: الوحدية أعلاه تغطيه كعمود أول

            // RESTRICT: لا يُحذف تصنيف فيه كتب
            $table->foreign('category_id')->references('id')->on('categories')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE books ADD CONSTRAINT books_price_check CHECK (price >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
