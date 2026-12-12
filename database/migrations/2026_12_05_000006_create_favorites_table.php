<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favorites', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('book_id');
            $table->timestamp('created_at')->useCurrent();

            // الزوج هو المفتاح: يمنع التكرار، وuser_id أولاً يسرّع "مفضلتي"
            $table->primary(['user_id', 'book_id']);
            $table->index('book_id');

            // المفضلة ليست سجلاً تاريخياً، فتُحذف مع أي من الطرفين
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('book_id')->references('id')->on('books')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }
};
