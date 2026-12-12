<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // تنبيه: هذا الاسم نفسه الذي تستخدمه قناة database notifications الجاهزة في Laravel،
        // فلا نستخدم تلك القناة مع هذا الجدول. جدولنا مخصص لنوعي الإشعار المطلوبين فقط
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id'); // المستلم
            // رمز النوع فقط (App\Enums\NotificationType)، والنص يُركَّب حسب اللغة
            $table->unsignedTinyInteger('type');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('order_item_id')->nullable(); // فارغ لإشعار الطلب الجديد
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            // يمنع إرسال نفس التذكير مرتين لنفس السطر
            $table->unique(['user_id', 'type', 'order_item_id']);
            // قائمة الإشعارات وغير المقروء
            $table->index(['user_id', 'read_at', 'created_at']);
            $table->index('order_id');
            $table->index('order_item_id');

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            $table->foreign('order_item_id')->references('id')->on('order_items')->cascadeOnDelete();
        });

        DB::statement('ALTER TABLE notifications ADD CONSTRAINT notifications_type_check CHECK (type IN (0, 1, 2, 3))');
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
