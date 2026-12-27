<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\FavoriteController;
use Illuminate\Support\Facades\Route;

// تذكرة التصنيفات والكتب

// أي مستخدم مسجّل (مستعير أو مدير): توثيق فقط بدون فحص دور
Route::middleware('auth:sanctum')->group(function () {
    Route::get('categories', [CategoryController::class, 'index']);
    Route::get('favorites', [FavoriteController::class, 'index']);
    Route::post('favorites', [FavoriteController::class, 'store']);
    Route::delete('favorites/{bookId}', [FavoriteController::class, 'destroy'])->whereNumber('bookId');
    Route::get('books', [BookController::class, 'index']);
    // {book} يحوّله لارافيل تلقائياً إلى كائن Book. غير موجود أو محذوف (soft) = 404
    Route::get('books/{book}', [BookController::class, 'show'])->whereNumber('book');
});

// صاحب المكتبة فقط: توثيق (auth:sanctum) ثم فحص الدور (admin). الترتيب مهم
Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    Route::post('categories', [CategoryController::class, 'store']);
    Route::post('books', [BookController::class, 'store']);
    Route::patch('books/{book}', [BookController::class, 'update'])->whereNumber('book');
    Route::delete('books/{book}', [BookController::class, 'destroy'])->whereNumber('book');
});
