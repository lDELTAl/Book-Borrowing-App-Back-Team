<?php

use App\Http\Controllers\Admin\BookController as AdminBookController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use Illuminate\Support\Facades\Route;

// مسارات الكتالوج (تذاكر علي): التصنيفات، الكتب، البحث، التفاصيل، وإدارة الكتب.
// تُحمَّل من routes/api.php فتأخذ البادئة /api تلقائياً.
// ملف مستقل لتجنب تضارب Git مع مسارات الشريك

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/categories', [CategoryController::class, 'index']);

    Route::get('/books', [BookController::class, 'index']);
    Route::get('/books/{book}', [BookController::class, 'show'])->whereNumber('book');

    // صاحب المكتبة فقط (الـ alias 'admin' معرّف في bootstrap/app.php)
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::post('/books', [AdminBookController::class, 'store']);
        Route::patch('/books/{book}', [AdminBookController::class, 'update'])->whereNumber('book');
        Route::delete('/books/{book}', [AdminBookController::class, 'destroy'])->whereNumber('book');
    });
});
