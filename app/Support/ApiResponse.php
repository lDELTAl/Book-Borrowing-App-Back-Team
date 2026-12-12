<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

// نقطة واحدة تبني كل استجابات الـ API، فيبقى الشكل موحداً كما في عقد الفرونت
final class ApiResponse
{
    // {success:true, message?, data?}  (الحقل الفارغ لا يُرسل، مثل رد تسجيل الخروج)
    public static function success(mixed $data = null, ?string $message = null, int $status = 200): JsonResponse
    {
        $body = ['success' => true];

        if ($message !== null) {
            $body['message'] = $message;
        }
        if ($data !== null) {
            $body['data'] = $data;
        }

        return response()->json($body, $status);
    }

    public static function created(mixed $data = null, ?string $message = null): JsonResponse
    {
        return self::success($data, $message, 201);
    }

    // $items هي العناصر بعد تحويلها (Resources) كمصفوفة
    public static function paginated(LengthAwarePaginator $paginator, array $items): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $items,
            'pagination' => [
                'page' => $paginator->currentPage(),
                'limit' => $paginator->perPage(),
                'total' => $paginator->total(),
                'pages' => $paginator->lastPage(),
            ],
        ]);
    }

    // {success:false, message, errors?}
    public static function error(string $message, int $status, ?array $errors = null): JsonResponse
    {
        $body = ['success' => false, 'message' => $message];

        if ($errors !== null) {
            $body['errors'] = $errors;
        }

        return response()->json($body, $status);
    }
}
