<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// مسارات الكتالوج (علي)
require __DIR__.'/catalog.php';

// مسارات الدخول والطلبات والدفع والإشعارات (الشريك) تُضاف هنا
