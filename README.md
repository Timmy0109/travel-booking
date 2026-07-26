# 旅遊報名管理系統 v2（Travel Booking Admin）

旅遊銷售業者的內部管理系統。詳細規格見 `CLAUDE.md`（長青鐵律）、
`docs/v2-功能規劃報告.md`（總綱與 ERD）、`openspec/`（各區塊正式規格）。

> 技術棧固定：PHP 8.3 + Laravel 11、Sanctum SPA session、Vue 3 + Vuetify 3 + Pinia + Vite、
> MySQL 8（utf8mb4）、Pest / Vitest。開發環境走 Docker（Laravel Sail 單容器含 Node），
> **本機不安裝 PHP/MySQL/Node**，一律以 `sail` 執行。

## 開發環境啟動

前置：安裝並**啟動 Docker Desktop**。

```bash
# 1) 環境檔
cp .env.example .env

# 2) 首次安裝 PHP 依賴（本機無 PHP，改用 composer 映像產生 vendor/）
docker run --rm -v "$(pwd)":/var/www/html -w /var/www/html \
  laravelsail/php83-composer:latest composer install

# 3) 啟動容器（laravel.test + mysql + phpmyadmin）
./vendor/bin/sail up -d

# 4) 應用金鑰與資料表
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan db:seed   # 建立初始帳號 admin@example.com / password

# 5) 前端依賴與 dev server（根 package.json 委派到 frontend/）
./vendor/bin/sail npm run install:frontend
./vendor/bin/sail npm run dev
```

瀏覽器開 **http://localhost:5173** → 登入頁。用 `admin@example.com` / `password` 登入。

> 建議把 `alias sail='./vendor/bin/sail'` 加進 shell，之後直接 `sail artisan ...`。

### 連接埠
| 服務 | 網址 |
|---|---|
| 前端（Vite） | http://localhost:5173 |
| API（Laravel） | http://localhost/api/v1 |
| phpMyAdmin | http://localhost:8080 |
| MySQL（對外） | localhost:3307 |

## 建立登入帳號

無註冊頁與帳號管理 UI，帳號一律用指令建立：

```bash
sail artisan users:create "王小明" wang@example.com --password=祕密
# 省略 --password 時預設為 password，請盡速更換
```

## 測試

```bash
sail test              # 後端 Pest（登入、users:create、煙霧）
sail npm run test      # 前端 Vitest（登入頁送出流程）
sail npm run build     # 前端建置驗證
```

## 開發流程（openspec）

每個功能區塊走 `openspec/`：**提案（changes/）→ 使用者逐項核可 → 實作 → 驗收 → 歸檔（併入 specs/）**。
規格未核可不動工；驗收未過不進下一區塊。每區塊一條 feature 分支，驗收後併回 `main`。

區塊路線圖：0 骨架 → 1 基礎資料 → 2 客人報名表主表 → 3 對帳金流 → 4 舊資料匯入 → 5 衍生視圖 → 6 加值。

## 注意

- `storage/app/*`（gsheet.xlsx、對帳報告、匯入 CSV 等真實個資）**絕不進 git**。
- 金額一律 INTEGER、只在後端 `OrderCalculator` 算；前端只顯示。
- 實作遇到的問題記於 `docs/開發問題紀錄.md`。
