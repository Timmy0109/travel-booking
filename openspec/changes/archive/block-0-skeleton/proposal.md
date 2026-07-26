# 區塊 0：專案骨架

## Why

v1 因畫面設計與使用者「單一主表」工作流不符而歸零（封存於 legacy-v1 分支），main 已無任何程式碼。
v2 所有後續區塊（基礎資料、主表、金流…）都需要一個可啟動、可登入、可測試的專案骨架作為地基。

## What Changes

- 以 Laravel Sail 建立 Laravel 11 專案（Docker 單容器含 Node，沿用 legacy-v1 驗證過的 compose 設定：5173 埠、Vite proxy）
- 建立 Vue 3 + Vuetify 3 + Pinia + Vue Router 前端骨架（`frontend/`，Vite 建置，指令走 `sail npm`）
- Sanctum 驗證＋極簡登入頁（無註冊頁、無帳號管理 UI）
- `users:create` artisan 指令建立登入帳號（含 seeder 建初始帳號）
- CLAUDE.md 依 v2 規格改寫（v1 的 11 表 schema 作廢，資料模型改由各區塊規格定義）
- 確保個資防護：`storage/app/.gitignore` 與根 `.gitignore` 排除 gsheet.xlsx 等檔案（已建，本區塊驗收確認）
- README 重寫：啟動方式、帳號建立、openspec 開發流程

## Capabilities

### New Capabilities
- `dev-environment`: Docker/Sail 開發環境——單容器（PHP 8.3 + MySQL 8 + Node）、一鍵啟動、所有指令透過 sail 執行
- `auth`: 內部使用者登入——Sanctum session 驗證、極簡登入頁、artisan 建帳號、未登入導向登入頁

### Modified Capabilities
（無——本專案尚無既有規格）

## Impact

- 全新目錄：Laravel 專案骨架（app/、config/、database/…）、`frontend/`、compose.yaml、`.env`
- 改寫：CLAUDE.md、README.md
- 不影響既有資料：`storage/app/` 個資檔（gsheet.xlsx、import-reconcile.csv）保留且不進 git
- 無新增第三方套件（皆為技術棧既定成員）

## 不做什麼（Non-goals）

- 不建任何業務資料表（agencies/orders/payments… 屬區塊 1~3）
- 不做註冊頁、帳號管理 UI、角色權限
- 不做主表畫面（區塊 2）
- 不安裝 Chart.js（區塊 6 才裝）
