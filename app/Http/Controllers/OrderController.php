<?php

namespace App\Http\Controllers;

use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// جهة المستعير: إنشاء طلبية، عرض طلباته، تأكيد الاستلام
class OrderController extends Controller
{
    private const DEFAULT_LIMIT = 50;

    public function __construct(private readonly OrderService $orders)
    {
    }

    // POST /api/orders
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $user = $request->user();
        // صاحب المكتبة لا يستعير من مكتبته
        abort_if($user->isAdmin(), 403, 'This action is unauthorized');

        $order = $this->orders->create($user, $request->validated());

        return ApiResponse::created((new OrderResource($order))->resolve(), 'Borrowing order created successfully');
    }

    // GET /api/orders/my?page=1&limit=50 : طلبات المستخدم الحالي فقط
    public function my(Request $request): JsonResponse
    {
        $limit = min(max((int) $request->query('limit', self::DEFAULT_LIMIT), 1), 100);

        $paginator = $this->orders->paginateForUser($request->user(), $limit);

        $items = $paginator->getCollection()
            ->map(fn (Order $order) => (new OrderResource($order))->resolve())
            ->all();

        return ApiResponse::paginated($paginator, $items);
    }

    // GET /api/orders/{order} : صاحب الطلبية أو صاحب المكتبة فقط
    public function show(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();
        abort_unless($order->user_id === $user->id || $user->isAdmin(), 403, 'This action is unauthorized');

        $order->load('items.book');

        return ApiResponse::success((new OrderResource($order))->resolve());
    }

    // PATCH /api/orders/{order}/status : المستعير يؤكد الاستلام (sent ← received) على طلبيته هو فقط
    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403, 'This action is unauthorized');

        $order = $this->orders->changeStatus($order, $request->targetStatus(), false);

        return ApiResponse::success([
            'order_id' => $order->id,
            'status' => $order->status->key(),
            'updated_at' => $order->updated_at?->toIso8601ZuluString(),
        ], 'Order status updated successfully');
    }
}
