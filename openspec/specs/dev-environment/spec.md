# dev-environment 規格

> 區塊 0 骨架驗收後歸檔；源自 `changes/archive/block-0-skeleton`。

## Purpose

Docker（Laravel Sail 單容器含 Node）一鍵開發環境；資料庫字元集與金額型別鐵律；個資檔案排除版控。

## Requirements

### Requirement: Docker 一鍵開發環境
系統 SHALL 以 Laravel Sail 提供完整開發環境（PHP 8.3、MySQL 8、Node），
開發者本機不需安裝 PHP/MySQL/Node，所有指令透過 `./vendor/bin/sail` 執行。

#### Scenario: 一次啟動
- **WHEN** 開發者執行 `sail up -d`
- **THEN** Laravel（:80）、MySQL、Vite dev server（:5173）皆可用，瀏覽 http://localhost:5173 看到登入頁

#### Scenario: 容器內工具鏈
- **WHEN** 開發者執行 `sail npm run dev`、`sail test`、`sail artisan migrate`
- **THEN** 指令皆在容器內執行成功，本機無需任何語言執行環境

### Requirement: 資料庫字元集與金額型別
資料庫 SHALL 使用 utf8mb4 / utf8mb4_unicode_ci；所有金額欄位 SHALL 使用 INTEGER（新台幣整數），
MUST NOT 使用 FLOAT/DOUBLE/DECIMAL 浮點型別。

#### Scenario: emoji 資料寫入
- **WHEN** 任一文字欄位寫入含 emoji 的字串（客戶暱稱常見）
- **THEN** 儲存與讀取皆不失真

### Requirement: 個資檔案排除版控
`storage/app/` 下的檔案（含 gsheet.xlsx、import-reconcile.csv 等真實個資）MUST NOT 進入 git 版控。

#### Scenario: 誤加防護
- **WHEN** 執行 `git add -A` 後檢視 `git status`
- **THEN** storage/app 下除 .gitignore 外無任何檔案被暫存
