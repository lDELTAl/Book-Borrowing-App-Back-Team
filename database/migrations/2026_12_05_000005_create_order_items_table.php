<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('book_id');
            $table->unsignedInteger('quantity')->default(1);
            $table->date('return_date');             // موعد مستقل لكل كتاب
            $table->timestamp('returned_at')->nullable(); // فارغ = لم يُرجَع بعد
            // نسخة من السعر وقت الطلب حتى لا يتغير أرشيف الطلبات القديمة
            $table->decimal('price_at_order', 12, 2);
            $table->timestamps();

            // يمنع تكرار نفس الكتاب بنفس الطلبية، ويغطي الفهرس على order_id
            $table->unique(['order_id', 'book_id']);
            $table->index('book_id');
            // كتب لم تُرجَع / متأخرة. لا فهرس منفصل على return_date لأنه مغطى هنا
            $table->index(['returned_at', 'return_date']);

            // السطر جزء من الطلبية: CASCADE
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            // الكتاب كيان مستقل وسجل الاستعارة يجب أن يبقى: RESTRICT
            $table->foreign('book_id')->references('id')->on('books')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_quantity_check CHECK (quantity >= 1)');
        DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_price_check CHECK (price_at_order >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
