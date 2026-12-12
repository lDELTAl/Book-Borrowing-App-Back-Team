<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id'); // المستعير صاحب الطلبية
            // 0 = قيد التحضير، 1 = تم الإرسال، 2 = مستلمة، 3 = ملغاة، 4 = بانتظار الموافقة (App\Enums\OrderStatus)
            $table->unsignedTinyInteger('status')->default(0);
            // 0 = غير مدفوع، 1 = مدفوع، 2 = مرفوض (App\Enums\PaymentStatus)
            $table->unsignedTinyInteger('payment_status')->default(0);
            // معلومات الدفع الشكلية: 0 = نقداً عند التسليم، 1 = شام كاش (App\Enums\PaymentMethod). لا نخزن أي بيانات بطاقات
            $table->unsignedTinyInteger('payment_method')->default(0);
            // مرجع عملية شام كاش الذي يرسله المستعير. الحالة تبقى غير مدفوع حتى يؤكده صاحب المكتبة
            // فريد حتى لا يُستخدم نفس المرجع لطلبيتين (NULL مسموح بتكراره)
            $table->string('transaction_reference', 100)->nullable()->unique();
            // وقت تأكيد صاحب المكتبة للدفع (وليس وقت إرسال المستعير للمرجع)
            $table->timestamp('paid_at')->nullable();
            // الموقع بالطلبية وليس بالمستخدم لأنه قد يختلف من طلب لآخر
            $table->text('delivery_location');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('notes')->nullable(); // ملاحظات المستعير على الطلبية
            // يُعبّأ مرة واحدة بنفس Transaction خصم المخزون
            $table->timestamp('shipped_at')->nullable();
            $table->timestamps();

            // الفهارس كلها لتقارير أو قوائم فعلية
            $table->index(['user_id', 'created_at']); // طلباتي + تقارير المستعير
            $table->index(['status', 'created_at']);  // قائمة صاحب المكتبة حسب الحالة
            $table->index('created_at');              // تقرير عدد الطلبيات بفترة
            $table->index('shipped_at');              // تقرير الكتب المستعارة بفترة

            // لا عمود total: قيمة مشتقة من order_items
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_status_check CHECK (status IN (0, 1, 2, 3, 4))');
        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_payment_status_check CHECK (payment_status IN (0, 1, 2))');
        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_payment_method_check CHECK (payment_method IN (0, 1))');
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
