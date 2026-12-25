<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// تذكرة الهوية والمصادقة. الملف يُحمَّل من routes/api.php فيرث البادئة /api
// ملف لكل تذكرة يمنع تضارب الدمج بين مساراتنا ومسارات شريكك

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);          // المستعير فقط
    Route::post('admin/login', [AuthController::class, 'adminLogin']); // صاحب المكتبة فقط

    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('users/me', [UserController::class, 'me']);
});
