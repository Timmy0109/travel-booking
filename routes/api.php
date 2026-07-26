<?php

use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Support\Facades\Route;

// 所有路由皆掛在 /api/v1 前綴下（見 bootstrap/app.php 的 apiPrefix）。
// 區塊 0 骨架：僅登入與煙霧端點；業務端點於後續區塊逐一加入。

// 煙霧端點（公開）
Route::get('/ping', fn () => response()->json([
    'ok' => true,
    'app' => config('app.name'),
    'time' => now()->toIso8601String(),
]));

// 登入（公開）
Route::post('/login', [AuthController::class, 'login']);

// 以下皆需登入（Sanctum SPA）
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'me']);
});
