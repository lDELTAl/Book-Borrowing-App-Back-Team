<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Controller رفيع: يستقبل الطلب (بعد تحقق الـ Request) ويسلّمه للـ Service ثم يرد. لا منطق عمل هنا
class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->auth->register($request->validated());

        return ApiResponse::created($this->authPayload($result), 'Account created successfully');
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->auth->attempt(
            $request->validated('type'),
            $request->validated('phone_or_email'),
            $request->validated('password'),
            UserRole::Borrower,
        );

        return ApiResponse::success($this->authPayload($result), 'Login successful');
    }

    public function adminLogin(LoginRequest $request): JsonResponse
    {
        $result = $this->auth->attempt(
            $request->validated('type'),
            $request->validated('phone_or_email'),
            $request->validated('password'),
            UserRole::Owner,
        );

        return ApiResponse::success($this->authPayload($result), 'Admin login successful');
    }

    public function logout(Request $request): JsonResponse
    {
        $this->auth->logout($request->user());

        return ApiResponse::success(message: 'Logged out successfully');
    }

    // نفس شكل الرد للتسجيل وللدخولين
    private function authPayload(array $result): array
    {
        return [
            'user' => (new UserResource($result['user']))->resolve(),
            'access_token' => $result['token'],
            'token_type' => 'Bearer',
        ];
    }
}
