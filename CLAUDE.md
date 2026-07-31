# 旅遊報名管理系統（Travel Booking Admin）v2

旅遊銷售業者的內部管理系統：向躉售旅行社採購行程後銷售給客戶，
管理訂單、三段金流、客戶歸戶、旅客資料、出團總表與 LINE 訊息模板。
使用者為內部業務（**目前僅一人**，多員工／角色權限屬未來 P3），繁體中文介面，無客戶端登入。

> **規格來源（權威）**：完整功能規劃、ERD、12 項已拍板決策、各區塊驗收條件見
> `docs/v2-功能規劃報告.md`；核可後的正式規格見 `openspec/specs/`。
> **本檔只載長青鐵律與慣例，不重釘資料表欄位**——欄位定義以各區塊 openspec 規格為準，
> 本檔與核可後規格衝突時，以規格為準。
> （v1 完整實作封存於 `legacy-v1` 分支，其 11 表 schema 已作廢，勿再參照。）

## 核心設計原則（v1 因違反此原則而歸零重來）

1. **「客人報名表」是唯一主表**——所有資料填在這一張表，其他視圖（對帳、出團、客戶）
   都從它衍生讀取。畫面以「一張大表、一頁看全」為中心。
   （**2026-07-31 決策**：主表列改為**唯讀＋點列開「訂單編輯」dialog** 編輯，
   取代原「格內直接編輯」；金額仍後端算、前端只顯示、禁展開列不變。
   詳見 `docs/設計規範-UI.md`「互動模型改版」節與 `docs/設計交付審查報告.md`。）
2. **禁用展開列**（expandable row）——v1 用展開列呈現明細、易讀性差，v2 禁用。
3. **「訂單業務」永遠指旅行社的窗口**（agency_contacts，LINE 名），不是內部員工；
   內部業務目前只有使用者本人。
4. 主表一級欄位不可缺：下單的旅行社、該旅行社的訂單業務窗口、訂單取消（獨立旗標）、日期排序。

## 技術棧（不可擅自更換）

- 開發環境：Docker（Laravel Sail，**單容器含 Node**），本機不安裝 PHP/MySQL/Node；
  所有指令一律透過 sail 執行（`sail artisan` / `sail npm` / `sail test`），文件與 README 也照此寫
- 後端：PHP 8.3 + Laravel 11，REST API 置於 `/api/v1`，Laravel Sanctum（SPA session）驗證
- 前端：Vue 3（Composition API + `<script setup>`）+ Vuetify 3 + Pinia + Vue Router，Vite 建置；
  主表用 `v-data-table`（欄凍結、欄頭排序、格內編輯）
- 資料庫：MySQL 8（Sail 容器），charset 一律 utf8mb4 / utf8mb4_unicode_ci
  （客戶暱稱與備註含 emoji，utf8 會炸）；金額一律 INTEGER（新台幣整數，不用 FLOAT/DECIMAL 浮點）
- 金額計算全部在後端 Service 層（`OrderCalculator`）完成，前端只顯示（加千分位），不計算
- 統計圖：Chart.js + vue-chartjs（**區塊 6 才安裝**，理由見規劃報告技術選型）
- 測試：Pest（後端必寫，業務規則 100% 覆蓋，金流規則無測試不實作）；前端關鍵元件用 Vitest
- 規格流程：openspec CLI（`openspec/`）——`changes/`（提案）→ 核可 → `specs/`（正式規格）
- 程式註解與 commit message 用繁體中文；資料表與欄位名用英文 snake_case

## 資料模型（總覽；欄位定案於各區塊規格，勿在此重釘）

ERD 見 `docs/v2-功能規劃報告.md` §4。實體概覽（依賴順序）：

- **agencies**（下單的旅行社）1—* **agency_contacts**（各社訂單業務窗口＝LINE 名）
- **customers**（客人；自參照 `merged_into_id` 供事後合併重複客人）
- **workflow_statuses**（訂單作業流程，可自增下拉選項）
- **orders**（訂單主體，**去正規化**：大人／不佔床／嬰兒各自的 qty × 客報／NET 欄，
  agency_id、agency_contact_id、customer_id、workflow_status_id、`cancelled` 獨立旗標）
- **order_extras**（額外費用/成本明細：`kind` = 代收代付 fee / 自吸 cost，名目＋金額）
- **payments**（收付款；`item` = deposit/balance/refund，工作日到帳、轉帳狀態）
- **order_travelers** *—1 **travelers**（旅客；護照號碼/圖片加密，屬區塊 5）
- **holidays**（國定假日，artisan 匯入）、**users**（登入帳號，artisan 建立）

> 計算欄位（已付訂金/尾款、未收尾款、合計利潤）**不落庫**，由後端從 payments/orders 即時計算。
> v2 **不做分潤/佣金（partners）**、無 suppliers/staff/tours/customer_aliases 獨立表——
> 承辦旅行社即 agencies、承辦窗口即 agency_contacts、客戶歸戶靠相似比對＋合併，非別名表。

## 業務規則（核心，違反即 bug；詳規與公式見規劃報告 §5 決策 9~12，各區塊附 Pest）

1. **應收客人** = Σ(各型客報 × 人數) + Σ order_extras(代收代付 fee)
2. **應付旅行社** = Σ(各型 NET × 人數) − 代收代付沖抵（fee 對旅行社亦同增）
3. **利潤** = Σ(客報 − NET) × 人數 − Σ 額外成本(自吸 cost)；**大人/不佔床/嬰兒三型都計**
   （修正試算表原公式漏算嬰兒差價，匯入對帳報告須註明差異來源）。**無分潤佣金項。**
4. **取消訂單**：`cancelled=true` 後利潤恆計為 0；退費以一筆 `payments.item=refund` 登記，
   OrderCalculator 將其**沖減「已收」**（不得用負數金額弄亂加總、不得只寫備註無法對帳）。
   多數取消為「未付款即取消」（無收付款紀錄，僅旗標＋利潤歸 0）。
5. **未收尾款** = 應收 − Σ payments(收/客人, 非 refund)；**未付餘額** = 應付 − Σ payments(付/旅行社)。
6. **三段金流**：客人付款給六千金（代收）→ 六千金撥款到本公司 → 本公司付 NET 給承辦旅行社。
   到帳日 `expected_settle_date` = 付款日加 N 個「工作日」：轉帳 N=2、刷卡 N=3，
   遇週六日與台灣國定假日順延（holidays 表＋`holidays:import` artisan 指令）。
7. **護照個資**：passport_no 與護照圖用 Laravel encrypted casts；列表 API 一律回傳遮罩（`31******9`）；
   完整值與圖片僅限授權角色，每次讀取寫 access log（誰/何時/哪位旅客）；
   回團後 90 天（可設定）排程刪除護照圖檔並留刪除紀錄。

## 介面慣例

- Vuetify 3、繁體中文、桌機優先但需可在手機瀏覽器操作日常查詢與收款登記
- 全域搜尋框：同時比對 order_no、group_code、客戶姓名、旅客姓名、出發日期
- 建立訂單／填客名時：打字即時顯示相似既有客戶，防止重複建檔（事後可「合併客人」補救）
- 旅行社／窗口同樣打字自動建檔＋相似提示
- 主表：全欄橫向捲動、左側基本欄凍結、欄頭排序（預設出發日期舊→新）、格內編輯即存
- 金額顯示加千分位；日期格式 YYYY-MM-DD

## 開發流程（openspec）

- 每區塊循環：**提案（`changes/`）→ 使用者逐項核可 → 實作 → 驗收 → 歸檔（併入 `specs/`）**。
  **規格未核可不動工；驗收未過不進下一區塊。** 每區塊一條 feature 分支，驗收後併回 main。
- 區塊路線圖（依賴順序，後面不回頭改前面）：
  區塊0 骨架 → 區塊1 基礎資料 → 區塊2 客人報名表主表 → 區塊3 對帳金流
  → 區塊4 舊資料匯入（gsheet.xlsx）→ 區塊5 衍生視圖（出團/客戶/護照）→ 區塊6 加值（LINE/統計）
- 遇到實作問題記錄於 `docs/開發問題紀錄.md` 並更新 README。

## 禁止事項

- 不要在前端計算任何金額（一律後端 OrderCalculator）
- 不要用浮點數存金額（一律 INTEGER 新台幣整數）
- 不要在未寫 Pest 測試的情況下實作業務規則（金流/利潤規則）
- 不要自行新增第三方套件而不說明理由
- 不要在本檔重釘資料表欄位——欄位規格屬各區塊 openspec，避免兩處打架
- 不要把 `storage/app/*`（gsheet.xlsx、匯入 CSV 等真實個資）加入 git
