## ADDED Requirements

### Requirement: 內部使用者登入
系統 SHALL 以 Laravel Sanctum（SPA session）提供登入；`/api/v1/*` 業務端點 SHALL 要求已驗證身分。
登入頁 SHALL 為極簡表單（email、密碼、記住我），系統 MUST NOT 提供註冊頁或帳號管理 UI。

#### Scenario: 登入成功
- **WHEN** 使用者在登入頁輸入正確 email 與密碼
- **THEN** 導向主頁，後續 API 請求皆帶已驗證 session

#### Scenario: 未登入攔截
- **WHEN** 未登入狀態直接開啟任何前端路由或呼叫 `/api/v1/*`
- **THEN** 前端導向登入頁；API 回 401

#### Scenario: 記住我
- **WHEN** 勾選「記住我」登入後關閉瀏覽器再開
- **THEN** 不需重新登入

### Requirement: artisan 建立帳號
系統 SHALL 提供 `users:create {name} {email} {--password=}` artisan 指令建立可登入帳號，
並 SHALL 提供 seeder 建立初始帳號。

#### Scenario: 新增同事帳號
- **WHEN** 執行 `sail artisan users:create "小美" mei@example.com`
- **THEN** 產生（或顯示）密碼並建立帳號，該帳號可立即登入
