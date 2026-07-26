## 1. Laravel 骨架

- [x] 1.1 Laravel 11 專案（PHP 8.3）※採方案 A：沿用改寫 legacy-v1 骨架（Laravel 11.31），本機無 PHP 故 composer install 走 laravelsail/php83-composer 映像
- [x] 1.2 搬用並改寫 legacy-v1 的 compose.yaml（單容器含 Node、發佈 5173 埠）與 .env.example
- [x] 1.3 MySQL 8 連線設定（utf8mb4 / utf8mb4_unicode_ci），`migrate:fresh` 跑通（清 v1 殘留，只留 users/cache/jobs/personal_access_tokens 4 表）
- [x] 1.4 確認 `git status` 看不到 storage/app 個資檔（vendor/node_modules/.env 亦已 ignored，已驗證）

## 2. 登入（auth）

- [x] 2.1 Sanctum SPA stateful 設定（bootstrap statefulApi、SANCTUM_STATEFUL_DOMAINS 含 localhost:5173）
- [x] 2.2 AuthController：POST /api/v1/login（支援記住我 remember）、POST /api/v1/logout、GET /api/v1/user
- [x] 2.3 `users:create` artisan 指令＋UserSeeder 初始帳號（已解耦 v1 的 Staff）
- [x] 2.4 Pest：登入成功/失敗、未驗證 401、登出、記住我 cookie（true/false）、users:create（含 emoji utf8mb4 圓周測試，Pest 13 passed）

## 3. 前端骨架

- [x] 3.1 frontend/ Vue 3 + Vuetify 3 + Pinia + Vue Router + Vite（根 package.json 委派 sail npm、Vite proxy /api 與 /sanctum）
- [x] 3.2 極簡登入頁（email/密碼/記住我）＋ auth store（csrf → login → me）
- [x] 3.3 路由守衛：未登入導向 /login；登入後進空白主頁 HomeView（App bar 顯示使用者與登出）
- [x] 3.4 Vitest：登入頁送出流程 + 路由守衛（未登入導向 /login、已登入進主頁）（4 passed）

## 4. 文件

- [x] 4.1 CLAUDE.md 依 v2 改寫（移除 v1 schema，指向 openspec/specs 與 docs/v2-功能規劃報告.md）
      ※ 2026-07 規格核對時提前完成（純文件、無程式碼）
- [x] 4.2 README 重寫：sail 啟動步驟、建帳號、openspec 開發流程
- [x] 4.3 docs/開發問題紀錄.md 開「v2 區塊 0」段落記錄實作問題

## 5. 驗收

- [~] 5.1 `sail up -d` 一次啟動 → 瀏覽器登入 → 進空白主頁
      ※ 機器驗證通過：容器健康、API `/api/v1/ping` 與 Vite dev server（:5173）皆回正常 HTML/JSON、Pest 登入全綠；
        瀏覽器點擊登入的視覺確認因 Chrome 擴充 tab 異常未完成，留待使用者實機確認（＝ 5.3）。
- [x] 5.2 `sail test`（13）與 `sail npm run test`（4）、`sail npm run build` 全綠
- [ ] 5.3 使用者實際操作驗收後，openspec archive 歸檔本 change
