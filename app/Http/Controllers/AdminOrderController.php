<?php

namespace App\Http\Controllers;

use App\Http\Requests\Order\IndexOrdersRequest;
use App\Http\Requests\Order\UpdateOrderStatusRequest;
use App\Http\Requests\Order\UpdatePaymentStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

// جهة صاحب المكتبة. كل مساراته خلف auth:sanctum + admin (انظر routes/api/orders.php)
class AdminOrderController extends Controller
{
    private const DEFAULT_LIMIT = 20;

    public function __construct(private readonly OrderService $orders)
    {
    }

    // GET /api/admin/orders?status=sent&page=1&limit=20
    public function index(IndexOrdersRequest $request): JsonResponse
    {
        $paginator = $this->orders->paginateForAdmin(
            $request->statusFilter(),
            (int) $request->validated('limit', self::DEFAULT_LIMIT),
        );

        $items = $paginator->getCollection()
            ->map(fn (Order $order) => (new OrderResource($order))->resolve())
            ->all();

        return ApiResponse::paginated($paginator, $items);
    }

    // PATCH /api/admin/orders/{order}/status : قيد التحضير ← تم الإرسال (خصم المخزون) ← مستلمة
    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        $order = $this->orders->changeStatus($order, $request->targetStatus(), true);

        return ApiResponse::success([
            'order_id' => $order->id,
            'status' => $order->status->key(),
            'updated_at' => $order->updated_at?->toIso8601ZuluString(),
        ], 'Order status updated successfully');
    }

    // PATCH /api/admin/orders/{order}/payment-status
    public function updatePaymentStatus(UpdatePaymentStatusRequest $request, Order $order): JsonResponse
    {
        $order = $this->orders->changePaymentStatus($order, $request->targetPaymentStatus());

        return ApiResponse::success([
            'order_id' => $order->id,
            'status' => $order->status->key(),
            'payment_status' => $order->payment_status->key(),
            'paid_at' => $order->paid_at?->toIso8601ZuluString(),
            'updated_at' => $order->updated_at?->toIso8601ZuluString(),
        ], 'Payment status updated successfully');
    }
}
