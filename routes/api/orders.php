<?php

use App\Http\Controllers\AdminOrderController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

// طلبات الاستعارة. الملف يُحمَّل من routes/api.php فيرث البادئة /api

// أي مستخدم مسجّل: الفحص الدقيق (من يملك الطلبية؟) داخل الـ Controller
Route::middleware('auth:sanctum')->group(function () {
    Route::post('orders', [OrderController::class, 'store']);
    // my قبل {order} حتى لا يُفهم "my" على أنه رقم طلبية (whereNumber يضمن ذلك أيضاً)
    Route::get('orders/my', [OrderController::class, 'my']);
    Route::get('orders/{order}', [OrderController::class, 'show'])->whereNumber('order');
    Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])->whereNumber('order');
});

// صاحب المكتبة فقط: توثيق ثم فحص الدور. الترتيب مهم
Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    Route::get('orders', [AdminOrderController::class, 'index']);
    Route::patch('orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->whereNumber('order');
    Route::patch('orders/{order}/payment-status', [AdminOrderController::class, 'updatePaymentStatus'])->whereNumber('order');
});
