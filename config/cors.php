<?php

return [

    /*
    |--------------------------------------------------------------------------
    | 跨來源資源共用（CORS）設定
    |--------------------------------------------------------------------------
    |
    | 供 Vue SPA（Vite dev server）以 Cookie 方式呼叫 API 使用。
    | Sanctum SPA 驗證需要 supports_credentials = true，
    | 且 allowed_origins 不可用萬用字元（含 credentials 時瀏覽器會擋）。
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie', 'login', 'logout'],

    'allowed_methods' => ['*'],

    // 前端開發網址；正式部署時改為實際網域。可用 FRONTEND_URL 覆寫。
    'allowed_origins' => array_filter([
        env('FRONTEND_URL', 'http://localhost:5173'),
        'http://localhost:5173',
        'http://127.0.0.1:5173',
    ]),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,

];
