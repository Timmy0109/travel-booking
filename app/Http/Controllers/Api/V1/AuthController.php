<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// 內部業務登入（Sanctum SPA，session 為主）
class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse|UserResource
    {
        if (! Auth::attempt($request->validated(), true)) {
            return response()->json(['message' => '帳號或密碼錯誤'], 422);
        }

        $request->session()->regenerate();

        return new UserResource(Auth::user());
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => '已登出']);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
