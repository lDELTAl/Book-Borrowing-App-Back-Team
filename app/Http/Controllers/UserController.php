<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    // GET /api/users/me : المستخدم صاحب التوكن (للعرض فقط)
    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success((new UserResource($request->user()))->resolve());
    }
}
