<?php

use Illuminate\Support\Facades\Route;

// v2 為 SPA：前端由 Vite 服務於 http://localhost:5173，Laravel 只負責 /api/v1 與 /sanctum。
// 根路徑僅回一則指引，避免誤以為後端壞掉。
Route::get('/', fn () => response()->json([
    'app' => config('app.name'),
    'note' => '前端請開 http://localhost:5173',
]));
