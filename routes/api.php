<?php

use App\Http\Controllers\Api\V1\AgencyContactController;
use App\Http\Controllers\Api\V1\AgencyController;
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

    // 區塊 1 基礎資料：旅行社
    Route::get('/agencies', [AgencyController::class, 'index']);
    Route::post('/agencies', [AgencyController::class, 'store']);
    Route::put('/agencies/{agency}', [AgencyController::class, 'update']);
    Route::delete('/agencies/{agency}', [AgencyController::class, 'destroy']);

    // 區塊 1 基礎資料：訂單業務窗口
    Route::get('/agencies/{agency}/contacts', [AgencyContactController::class, 'index']);
    Route::post('/agencies/{agency}/contacts', [AgencyContactController::class, 'store']);
    Route::put('/agency-contacts/{agencyContact}', [AgencyContactController::class, 'update']);
    Route::delete('/agency-contacts/{agencyContact}', [AgencyContactController::class, 'destroy']);
});
