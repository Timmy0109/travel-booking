## 1. Laravel 骨架

- [ ] 1.1 以 Sail 建立 Laravel 11 專案（composer create-project + sail 安裝，PHP 8.3）
- [ ] 1.2 搬用並改寫 legacy-v1 的 compose.yaml（單容器含 Node、發佈 5173 埠）與 .env.example
- [ ] 1.3 MySQL 8 連線設定（utf8mb4 / utf8mb4_unicode_ci），`sail artisan migrate` 跑通預設 migrations
- [ ] 1.4 確認 `git status` 看不到 storage/app 個資檔（.gitignore 已建，驗證即可）

## 2. 登入（auth）

- [ ] 2.1 Sanctum 安裝與 SPA stateful 設定（SANCTUM_STATEFUL_DOMAINS 含 localhost:5173）
- [ ] 2.2 AuthController：POST /api/v1/login（支援記住我）、POST /api/v1/logout、GET /api/v1/me
- [ ] 2.3 `users:create` artisan 指令＋UserSeeder 初始帳號
- [ ] 2.4 Pest：登入成功/失敗、未驗證 401、users:create 建立可登入帳號

## 3. 前端骨架

- [ ] 3.1 frontend/ 建 Vue 3 + Vuetify 3 + Pinia + Vue Router + Vite（sail npm 委派、Vite proxy /api 與 /sanctum）
- [ ] 3.2 極簡登入頁（email/密碼/記住我）＋ auth store（csrf → login → me）
- [ ] 3.3 路由守衛：未登入導向 /login；登入後進空白主頁（App bar 顯示使用者與登出）
- [ ] 3.4 Vitest 基礎設定＋登入頁送出流程測試

## 4. 文件

- [x] 4.1 CLAUDE.md 依 v2 改寫（移除 v1 schema，指向 openspec/specs 與 docs/v2-功能規劃報告.md）
      ※ 2026-07 規格核對時提前完成（純文件、無程式碼）
- [ ] 4.2 README 重寫：sail 啟動步驟、建帳號、openspec 開發流程
- [ ] 4.3 docs/開發問題紀錄.md 開「v2 區塊 0」段落記錄實作問題

## 5. 驗收

- [ ] 5.1 `sail up -d` 一次啟動 → 瀏覽器登入 → 進空白主頁
- [ ] 5.2 `sail test` 與 `sail npm run test`、`sail npm run build` 全綠
- [ ] 5.3 使用者實際操作驗收後，openspec archive 歸檔本 change
