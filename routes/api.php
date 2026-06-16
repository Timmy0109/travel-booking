<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\MetaController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\OrderItemController;
use App\Http\Controllers\Api\V1\OrderTravelerController;
use App\Http\Controllers\Api\V1\PartnerController;
use App\Http\Controllers\Api\V1\PassportController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\StaffController;
use App\Http\Controllers\Api\V1\SupplierController;
use App\Http\Controllers\Api\V1\TourController;
use App\Http\Controllers\Api\V1\TravelerController;
use Illuminate\Support\Facades\Route;

// 所有路由皆掛在 /api/v1 前綴下（見 bootstrap/app.php 的 apiPrefix）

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

    // 列舉選項（前端下拉，標籤與後端同源）
    Route::get('meta/enums', [MetaController::class, 'enums']);

    // 客戶
    Route::apiResource('customers', CustomerController::class)->only(['index', 'store', 'show', 'update']);

    // 訂單
    Route::get('orders', [OrderController::class, 'index']);
    Route::post('orders', [OrderController::class, 'store']);
    Route::get('orders/{order}', [OrderController::class, 'show']);
    Route::patch('orders/{order}', [OrderController::class, 'update']);
    Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus']);

    // 訂單明細（編輯後回傳父訂單 OrderResource，含重算後金額）
    Route::post('orders/{order}/items', [OrderItemController::class, 'store']);
    Route::patch('order-items/{item}', [OrderItemController::class, 'update']);
    Route::delete('order-items/{item}', [OrderItemController::class, 'destroy']);

    // 收款（巢狀於訂單 + 跨訂單列表/更新）
    Route::get('orders/{order}/payments', [PaymentController::class, 'index']);
    Route::post('orders/{order}/payments', [PaymentController::class, 'store']);
    Route::get('payments', [PaymentController::class, 'all']);
    Route::patch('payments/{payment}', [PaymentController::class, 'update']);

    // 行程／團
    Route::get('tours', [TourController::class, 'index']);
    Route::get('tours/{tour}', [TourController::class, 'show']);
    Route::post('tours', [TourController::class, 'store']);
    Route::patch('tours/{tour}', [TourController::class, 'update']);
    Route::get('tours/{tour}/roster', [TourController::class, 'roster']);

    // 基礎資料（建單下拉 + 設定頁 CRUD）
    Route::get('suppliers', [SupplierController::class, 'index']);
    Route::post('suppliers', [SupplierController::class, 'store']);
    Route::patch('suppliers/{supplier}', [SupplierController::class, 'update']);
    Route::get('partners', [PartnerController::class, 'index']);
    Route::post('partners', [PartnerController::class, 'store']);
    Route::patch('partners/{partner}', [PartnerController::class, 'update']);
    Route::get('staff', [StaffController::class, 'index']);
    Route::post('staff', [StaffController::class, 'store']);
    Route::patch('staff/{staff}', [StaffController::class, 'update']);

    // 旅客
    Route::get('travelers', [TravelerController::class, 'index']);
    Route::post('travelers', [TravelerController::class, 'store']);
    Route::get('customers/{customer}/travelers', [TravelerController::class, 'indexByCustomer']);
    Route::get('travelers/{traveler}', [TravelerController::class, 'show']);
    Route::patch('travelers/{traveler}', [TravelerController::class, 'update']);

    // 訂單旅客（房型；出團總表內聯改房）
    Route::post('orders/{order}/travelers', [OrderTravelerController::class, 'store']);
    Route::patch('order-travelers/{orderTraveler}', [OrderTravelerController::class, 'update']);
    Route::delete('order-travelers/{orderTraveler}', [OrderTravelerController::class, 'destroy']);

    // 護照敏感操作（每次寫 access log）
    Route::post('travelers/{traveler}/passport-image', [PassportController::class, 'upload']);
    Route::get('travelers/{traveler}/passport-number', [PassportController::class, 'number']);
    Route::patch('travelers/{traveler}/passport-number', [PassportController::class, 'updateNumber']);
    Route::get('travelers/{traveler}/passport-image', [PassportController::class, 'image']);
    Route::delete('travelers/{traveler}/passport-image', [PassportController::class, 'destroy']);
});
