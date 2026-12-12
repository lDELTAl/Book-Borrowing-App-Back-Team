<?php

namespace App\Exceptions;

use App\Support\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

// يحوّل كل الأخطاء في مسارات /api إلى الشكل الموحد {success:false, message, errors?}
// ترتيب التسجيل مهم: الأخص أولاً، والأعم (HttpException ثم Throwable) في الآخر
final class ApiExceptionHandler
{
    public static function register(Exceptions $exceptions): void
    {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e) => self::wantsJson($request)
        );

        // 422: الفرونت يتوقع نصاً واحداً لكل حقل، بينما لارافيل يعطي مصفوفة رسائل
        $exceptions->render(function (ValidationException $e, Request $request) {
            if (! self::wantsJson($request)) {
                return null;
            }

            $errors = collect($e->errors())->map(fn ($messages) => $messages[0])->all();

            return ApiResponse::error('Validation failed', 422, $errors);
        });

        // 401: بدون هذا يحاول لارافيل التحويل لصفحة login غير الموجودة
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            return self::wantsJson($request) ? ApiResponse::error('Unauthenticated', 401) : null;
        });

        // 403 (لارافيل يحوّل AuthorizationException إلى AccessDeniedHttpException قبل وصولها هنا)
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            return self::wantsJson($request) ? ApiResponse::error('This action is unauthorized', 403) : null;
        });

        // 404 (يشمل ModelNotFoundException، وكتاباً محذوفاً soft عند Route Model Binding)
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            return self::wantsJson($request) ? ApiResponse::error('Resource not found', 404) : null;
        });

        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            return self::wantsJson($request) ? ApiResponse::error('Method not allowed', 405) : null;
        });

        // أي abort(409, 'رسالة') أو 429 وغيرها: نحافظ على كودها ورسالتها
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (! self::wantsJson($request)) {
                return null;
            }

            return ApiResponse::error($e->getMessage() !== '' ? $e->getMessage() : 'Request failed', $e->getStatusCode());
        });

        // 500: لا نكشف تفاصيل الخطأ للعميل. في وضع debug نترك لارافيل يعرض التفاصيل لنا
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! self::wantsJson($request) || config('app.debug')) {
                return null;
            }

            return ApiResponse::error('Server error', 500);
        });
    }

    private static function wantsJson(Request $request): bool
    {
        return $request->is('api/*') || $request->expectsJson();
    }
}
