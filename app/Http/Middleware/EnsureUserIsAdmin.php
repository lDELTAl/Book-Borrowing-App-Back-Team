<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// يُستخدم بعد auth:sanctum:  ->middleware(['auth:sanctum', 'admin'])
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return ApiResponse::error('Unauthenticated', 401);
        }

        if (! $user->isAdmin()) {
            return ApiResponse::error('This action is unauthorized', 403);
        }

        return $next($request);
    }
}
