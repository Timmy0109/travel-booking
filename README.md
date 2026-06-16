# 旅遊報名管理系統（Travel Booking Admin）

旅遊銷售業者的內部管理系統。後端 Laravel 11（REST API `/api/v1`，Sanctum SPA 驗證），
前端 Vue 3 + Vuetify 3 + Pinia + Vue Router，資料庫 MySQL 8，全程以 Docker（Laravel Sail）運行。
詳細業務規格見 [`CLAUDE.md`](./CLAUDE.md)。

> 本機**不需**安裝 PHP / Composer / Node / MySQL，只需 Docker Desktop。

---

## 一、環境需求

- [Docker Desktop](https://www.docker.com/products/docker-desktop/)（已內含 Docker Compose v2）
- 首次啟動會自動建置 PHP 8.3 映像並下載 MySQL 8.4、phpMyAdmin，請保持網路暢通。

## 二、一行啟動

```bash
# 1. 複製環境設定（首次）
cp .env.example .env

# 2. 安裝後端相依套件（用容器化 Composer，本機免裝 PHP）
docker run --rm -v "$(pwd)":/opt -w /opt laravelsail/php83-composer:latest \
  composer install

# 3. 啟動所有容器（背景執行；首次會建置映像）
./vendor/bin/sail up -d

# 4. 產生 App Key、建立資料表、建立初始登入帳號
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan db:seed          # 建立初始登入帳號 admin@example.com / password

# 5. 安裝並啟動前端（Sail 內建 node）
./vendor/bin/sail npm run install:frontend
./vendor/bin/sail npm run dev
```

> 建議在 shell 設定別名 `alias sail='./vendor/bin/sail'`，以下文件皆以 `sail` 表示。
>
> **登入帳號**：本系統無註冊頁，帳號用 artisan 建立。初始帳號由 `db:seed` 產生（`admin@example.com` / `password`）；
> 新增同事帳號：`sail artisan users:create "姓名" 信箱 --password=密碼`（會一併建立關聯的 staff 業務名冊）。

## 三、各服務網址

| 服務 | 網址 | 說明 |
| --- | --- | --- |
| 後端 API | <http://localhost/api/v1> | 例如 `GET /api/v1/ping` 煙霧端點 |
| 健康檢查 | <http://localhost/up> | Laravel health check |
| 前端 SPA（Vite） | <http://localhost:5173> | `sail npm run dev` 啟動後 |
| phpMyAdmin | <http://localhost:8080> | 人工查資料（以 root 自動登入） |
| MySQL | `localhost:3307` | 帳號 `sail` / 密碼 `password`，DB `travel_booking`（容器內為 3306） |

## 四、常用指令

```bash
sail up -d            # 啟動容器（背景）
sail down             # 停止容器（資料保留在 volume）
sail ps               # 查看容器狀態
sail artisan migrate  # 執行 migration
sail artisan tinker   # 進入 REPL
sail test             # 執行 Pest 後端測試
sail npm run dev      # 啟動前端 dev server（委派到 frontend/）
sail npm run build    # 前端打包
sail npm run test     # 前端 Vitest 測試
```

## 五、測試

- **後端（Pest）**：`sail test` — 測試使用獨立的 `testing` 資料庫（容器自動建立）。
  煙霧測試見 `tests/Feature/SmokeTest.php`。
- **前端（Vitest）**：`sail npm run test` — 元件測試見
  `frontend/src/components/__tests__/`。

## 六、資料庫與字元集

- 資料庫、連線與所有 migration 一律 `utf8mb4` / `utf8mb4_unicode_ci`
  （客戶別名與備註含 emoji）。`compose.yaml` 已在 MySQL 伺服器層級強制此設定。
- 金額一律以 **INTEGER**（新台幣整數）儲存，不使用浮點數。
- MySQL 資料持久化於 Docker volume `sail-mysql`，`sail down` 不會清除；
  如需完全清除請用 `sail down -v`（**會刪除所有資料，請謹慎**）。

## 七、資料庫備份

提供兩種等效做法，輸出皆為 `storage/app/backups/backup-*.sql.gz`：

**做法 A — Artisan 指令（容器內）**

```bash
sail artisan backup:run            # 立即備份，預設保留 14 天
```
已於 `routes/console.php` 註冊每日 02:00（Asia/Taipei）自動執行。
需在主機啟用 Laravel 排程器（擇一）：

```bash
# 簡易：背景常駐
sail artisan schedule:work
# 正式：主機 crontab 每分鐘觸發
* * * * * cd /Users/timoli/travel-booking && ./vendor/bin/sail artisan schedule:run >/dev/null 2>&1
```

**做法 B — 主機腳本（不依賴容器內 mysql-client，最穩定）**

```bash
./scripts/backup.sh
# 每日排程（主機 crontab）：
0 2 * * * cd /Users/timoli/travel-booking && ./scripts/backup.sh >> storage/logs/backup.log 2>&1
```

## 八、認證（Sanctum SPA）

- 採 Cookie-based SPA 驗證。前端登入流程：先 `GET /sanctum/csrf-cookie`，再帶 Cookie 呼叫 API。
- 信任來源與 Cookie 設定見 `.env` 的 `SANCTUM_STATEFUL_DOMAINS`、`SESSION_DOMAIN`、`FRONTEND_URL`。
- 前端 axios 實例（`frontend/src/lib/api.js`）已設 `withCredentials`，baseURL 為 `/api/v1`，
  並透過 Vite proxy 轉送到後端容器。

## 九、目錄結構（重點）

```
travel-booking/
├── CLAUDE.md            # 業務規格（權威來源）
├── docs/                # 既有素材 + 開發問題紀錄.md
├── compose.yaml         # Sail 容器定義（app / mysql / phpmyadmin）
├── app/ bootstrap/ config/ database/ routes/ tests/   # Laravel 後端
├── scripts/backup.sh    # 主機端備份腳本
└── frontend/            # Vue 3 + Vuetify 3 SPA
    ├── vite.config.js   # 含 API proxy 與 Vitest 設定
    └── src/
```

## 十、疑難排解與開發問題紀錄

開發過程遇到的所有問題、原因與解法，逐條記錄在
[`docs/開發問題紀錄.md`](./docs/開發問題紀錄.md)；下列為最常踩到的幾項摘要：

| 症狀 | 解法 |
| --- | --- |
| `laravel/laravel` 裝成 13 | 鎖版本 `composer create-project laravel/laravel:^11.0` |
| MySQL 起不來 `port 3306 ... address already in use` | `.env` 設 `FORWARD_DB_PORT=3307`（容器內仍 3306） |
| 找不到 `docker-compose.yml` | 新版 Sail 用 `compose.yaml`，Compose v2 等效 |
| `sail mysql -e` 沒有輸出 | 改用 `sail exec -T mysql mysql -usail -ppassword -e "..."` |
| 備份 mysqldump 出現 PROCESS 權限警告 | 已加 `--no-tablespaces`；備份指令分步檢查 exit code |
| `sail test` 找不到 `Pest.php` | 由 `tests/Pest.php` 提供（Pest 3 無 `pest:install`） |

## 十一、資料模型與業務規則

- **11 張業務表 + `holidays`**：Model 在 `app/Models/`、enum 在 `app/Enums/`（13 個）、migration 在 `database/migrations/2026_06_14_*`。
- **金額一律在後端 Service 計算**（前端只顯示）：`app/Services/OrderCalculator.php`（規則 1~5、8）、`WorkingDayService.php`（規則 6 工作日順延）、`SerialNumberService.php`（單號 `TTR{yy}-xxxx` / `R{yy}-xxxx`）。
- **業務規則 1~6、8 已由 Pest 100% 覆蓋**：`tests/Feature/OrderCalculatorTest.php`、`WorkingDayServiceTest.php`、`SerialNumberServiceTest.php`、`TravelerEncryptionTest.php`。
- **護照個資**：`passport_no`、`passport_img_path` 以 `encrypted` cast 加密；列表用 `traveler.masked_passport_no` 取遮罩值（如 `31******9`）。
- **匯入年度假日**：`sail artisan holidays:import database/data/holidays-2026.csv`（農曆連假請依官方公告補匯入）。
- 規格未明而由實作補上的決策，記於 [`docs/開發問題紀錄.md`](./docs/開發問題紀錄.md) 階段二。

## 十二、API 端點（`/api/v1`）

除 `login`、`ping` 外皆需登入（Sanctum SPA）。金額一律由後端算好回傳。

| 方法 | 路徑 | 說明 |
| --- | --- | --- |
| POST | `/login` ／ `/logout` | 登入／登出 |
| GET | `/user` | 目前登入使用者 |
| GET | `/meta/enums` | 列舉選項（前端下拉，標籤與後端同源） |
| GET / POST | `/customers` | 列表（`?search=` 比對別名）／建立 |
| GET / PUT | `/customers/{id}` | 明細／更新 |
| GET / POST | `/orders` | 列表（`?search=` 全域搜尋）／建立（含 items） |
| GET / PATCH | `/orders/{id}` | 明細（含 `amounts`）／更新欄位（合約、收據、備註、夥伴、業務、狀態） |
| PATCH | `/orders/{id}/status` | 僅更新訂單狀態 |
| POST | `/orders/{id}/items` | 新增明細 |
| PATCH / DELETE | `/order-items/{id}` | 更新／刪除明細（皆回父訂單重算金額；禁刪到 0 筆） |
| GET / POST | `/orders/{id}/payments` | 該訂單收款列表／登記（自動算撥款日、可開立收據） |
| GET / PATCH | `/payments` ／ `/payments/{id}` | 跨訂單收款列表（`?search=`/`?status=`）／更新（標記結算等） |
| GET / POST / PATCH | `/tours`、`/tours/{id}` | 行程列表／建立／更新 |
| GET | `/tours/{id}/roster` | 出團名單（該團所有旅客＋房型） |
| POST / PATCH / DELETE | `/orders/{id}/travelers`、`/order-travelers/{id}` | 指派旅客至訂單／改房型餐食／移除 |
| GET / POST | `/travelers` ／ `/customers/{id}/travelers` | 旅客一頁式列表（遮罩）／某客戶旅客 |
| GET / PATCH | `/travelers/{id}` | 明細（遮罩）／更新非護照欄位 |
| GET / POST / PATCH / DELETE | `/suppliers`、`/partners`、`/staff`（含 `/{id}`） | 基礎資料列表／建立／更新 |

**樂觀並發（D3）**：`PATCH /orders/{id}`、`PATCH|DELETE /order-items/{id}`、`PATCH /payments/{id}` 接受 `expected_updated_at`；
若資料已被他人更新回 **409**「資料已被他人更新，請重新整理」。

測試：`tests/Feature/Api/`（Auth／Customer／Order／OrderItem／Payment／PaymentUpdate／Tour／BaseData／Meta／Concurrency／Traveler／OrderTraveler／Passport）。後端共 **81 passed**。

## 十三、護照個資保護（規則 9）

- **加密儲存**：`passport_no` 與圖檔路徑用 `encrypted` cast；圖檔**內容**再經 `Crypt` 加密存於 private disk（`storage/app/private`，非公開）。
- **遮罩**：列表／明細一律回遮罩（如 `31******9`），不輸出完整號碼與圖檔路徑。
- **授權讀取＋稽核**：完整號碼／圖檔須走專用端點，**每次讀取／上傳／刪除都寫 `passport_access_logs`**（誰／何時／哪位旅客／動作／IP）。目前所有登入者皆可讀，靠 log 稽核（未設角色）。
- **保留刪除**：回團後（`tour.depart_date + days` 起算）滿 `PASSPORT_IMAGE_RETENTION_DAYS` 天（預設 **365**）由排程刪「圖檔」，**護照號碼永久保留**。
  - 手動：`sail artisan passports:purge-images [--days=N]`
  - 排程：每日 03:00（`routes/console.php`），需啟用排程器（同備份）。
- **端點**：`POST /travelers`、`GET /customers/{id}/travelers`、`GET /travelers/{id}`、`POST|GET|DELETE /travelers/{id}/passport-image`、`GET|PATCH /travelers/{id}/passport-number`（改號亦寫稽核）。

## 十四、前端畫面與操作

> 樣式為**功能版**，之後會交設計師調整外觀。設計取向：Vuetify 預設、最少自訂 CSS、邏輯（store/composable）與外觀分離，方便重新換皮。

啟動：`sail npm run dev` → 瀏覽器開 <http://localhost:5173>，以 artisan 建立的帳號登入。左側導覽切換畫面：

| 畫面 | 路徑 | 重點 |
| --- | --- | --- |
| 登入 | `/login` | 極簡登入（Email＋密碼，記住我）。無註冊／使用者管理（帳號走 artisan） |
| 訂單總表 | `/orders` | 一頁式表格、伺服器分頁、全域搜尋；狀態/合約/收據/備註/業務/夥伴**即時內聯**；展開列編輯**明細金額**（整列編輯＋明確儲存，改既有價格跳確認）；金額皆後端算；每列可產生 LINE 通知 |
| 收款登記 | `/payments` | 跨訂單收款表；登記收款（自動算撥款日、可開收據）；結算日/狀態內聯 |
| 金流提示 | `/cashflow` | 未收尾款清單＋撥款即將到期（純顯示後端既算欄位） |
| 客戶歸戶 | `/customers` | 客戶表內聯編輯；新增時即時相似客戶提示防重複；別名唯讀 |
| 旅客資料 | `/travelers` | 護照號碼遮罩；授權檢視完整值/圖檔（每次寫稽核 log，操作前提示） |
| 出團總表 | `/roster` | 選團看名單；房號/房型/餐食內聯；**匯出 CSV／列印**；行程建立/編輯 |
| 基礎資料 | `/settings` | 承辦旅行社／夥伴／業務名冊 CRUD |

**編輯模式（重要）**：金流欄位（金額/數量）採「整列編輯→明確儲存」並對既有金額再確認，避免誤改；
低風險欄位即時內聯（樂觀更新、失敗回滾）。多人同改同一筆金流資料時，後寫會收到 409 提示重新整理。

**前端測試**：`sail npm run test`（Vitest）—— `formatTWD`、`useInlinePatch`（樂觀＋回滾）共 9 passed。

> 註：根目錄原 Laravel 預設前端骨架（`tailwind.config.js`/`postcss.config.js`/根 `vite.config.js`/`resources/css|js`）已移除——
> 本系統前端一律在 `frontend/`（Vuetify，不用 Tailwind）。`GET /` 僅為精簡說明頁。
