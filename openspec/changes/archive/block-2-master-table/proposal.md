# 區塊 2：客人報名表（主表）

## Why

「客人報名表」是 v2 唯一主表，所有資料填在這一張表，其他視圖（對帳、出團、客戶）都從它衍生。
v1 因畫面不符「單一大表、一頁看全、格內直接編輯」而歸零。本區塊建立主表的資料骨幹
（orders／order_extras／customers／workflow_statuses）、金流計算引擎（OrderCalculator，決策 9~11）、
以及主表畫面（全欄橫捲＋左凍結＋格內編輯即存＋排序＋篩選＋彈窗新增＋取消＋客人自動歸戶）。
區塊 1.5 已用真實 263 訂單／281 收付款驗證此 schema 可無損承載、利潤公式重現試算表 260/263。

## What Changes

- **資料表**（utf8mb4、金額 INTEGER）：
  - `orders`：去正規化訂單主體（見下欄位）。
  - `order_extras`：額外費用/成本明細（`kind`=fee 代收代付／cost 自吸；名目＋金額）。
  - `customers`：客人（`merged_into_id` 自參照，供事後合併重複客人）。
  - `workflow_statuses`：訂單流程（可自增下拉，seed 預設六種）。
- **OrderCalculator**（後端 Service，決策 9~11，**金流規則 100% Pest 覆蓋**）：
  即時計算「應收客人／應付旅行社／利潤」，取消單利潤恆 0。**不落庫**。
  （已收／未收／未付＝依賴 payments，屬區塊 3；本區塊這些欄回 0 或以「—」呈現，介面預留。）
- **主表 API**（`/api/v1`，auth:sanctum）：orders CRUD＋格內單欄更新、order_extras 明細、
  customers 歸戶建議（重用 `SimilarityMatcher`）、workflow_statuses 讀取／自增、
  篩選（狀態／日期區間／旅行社／全域搜尋）、彈窗新增（含客人自動歸戶）、取消旗標切換。
- **主表前端**（Approach A，桌機優先可手機瀏覽）：`v-data-table` 全欄橫捲、左側基本欄凍結、
  欄頭排序（預設出發日期舊→新）、**格內編輯即存**（金額類直接改、歸戶類彈窗選既有／新建）、
  額外費/成本明細小面板、取消訂單（利潤歸 0、列變灰、可篩），全程不離開主表。
  （Vuetify 3 無原生凍結欄與格內編輯，需自建——見 design.md。）

## Capabilities

### New Capabilities
- `order-calculator`：金流計算引擎——應收客人／應付旅行社／利潤，代收代付 fee 兩邊同增、
  自吸 cost 扣利潤、大人/不佔/嬰兒三型都計、取消單利潤歸 0。純後端、不落庫、Pest 全覆蓋。
- `master-table`：客人報名表主表——orders/extras/customers/workflow CRUD、格內編輯即存、
  凍結欄、排序、篩選、全域搜尋、彈窗新增、客人自動歸戶、取消旗標。

### Modified Capabilities
- `basic-data`：補上「被訂單引用禁刪」的參照保護（區塊 1 遺留 TODO：agencies／agency_contacts
  被 orders 引用時 restrict 刪除並提示）。

## 已核可的設計決策（逐項，2026-07-26 定案）

**決策 A — 範圍邊界（區塊 2 vs 區塊 3）✅ 只做應收/應付/利潤**
本區塊做：orders/extras/customers/workflow＋OrderCalculator（**應收／應付／利潤**）＋主表
（檢視／格內編輯／篩選／新增／取消／歸戶／extras）。
**留區塊 3**：payments 收付款登記、已收／未收尾款／未付餘額、側滑收款面板、到帳日自動算。

**決策 B — 額外費用/成本的兩種 kind ✅（金流，使用者釐清）**
- `kind=fee`（**代收代付**，例：客人自費行程、簽證費）：應收客人 +fee **且** 應付旅行社 +fee
  （pass-through，兩邊同增）→ **利潤不變**。
- `kind=cost`（**自吸成本**，例：單方送網卡、印刷品贈品）：應收/應付**不動** → **直接扣利潤**。
- 公式：應收 = Σ(客報×人數)+Σfee；應付 = Σ(NET×人數)+Σfee；利潤 = Σ(客報−NET)×人數 − Σcost。
  取消單利潤恆 0；無分潤佣金。（區塊 1.5 已驗證利潤公式重現試算表 260/263。）

**決策 C — 訂單編號 TTR{yy}-{4位流水} ✅ 取建立年**
- yy 取「**建立年**（下單當年）」；流水每年從 0001 起遞增、補零 4 位（如 TTR26-0001）。
- 匯入（區塊 4）沿用舊有 order_no；本區塊只負責「新建訂單時自動產生下一號」。
- 併發時以 DB 唯一約束＋重試避免撞號。

**決策 D — 主表可編輯策略與分階段實作 ✅（Approach A，既定）**
- 格內編輯：**金額/人數/日期/文字類直接格內改即存**；**旅行社/窗口/客人（歸戶類）用彈窗**
  （打字相似提示→選既有或新建），避免誤改關聯。狀態/流程用格內下拉。
- 實作分兩階段：①後端資料表＋OrderCalculator＋API＋Pest（金流先鎖對）→ ②主表前端 UI。

## Impact

- 新增：4 張 migration＋4 個 Model（factory）；`app/Services/OrderCalculator.php`；
  orders/extras/customers/workflow 的 Controller＋Form Request；
  前端主表頁（`views/MasterTableView.vue`）＋格內編輯/凍結欄自建元件＋Pinia store＋路由。
- 改：`basic-data` 補參照保護；App bar 加主表入口（設為預設首頁）。
- 重用：`SimilarityMatcher`（客人歸戶）、區塊 1.5 的欄位對映知識。
- 無新增第三方套件（v-data-table 為 Vuetify 內建；凍結欄/格內編輯自建）。

## 不做什麼（Non-goals）

- 不做 payments 收付款登記、已收/未收/未付、側滑收款面板、到帳日（區塊 3）。
- 不做出團總表／客戶查詢／護照（區塊 5）、統計圖（區塊 6）。
- 不做舊資料匯入 UI（區塊 4；解析器已於區塊 1.5 備妥）。
- 不做多人並發樂觀鎖（TODOS P3；但主表 API 一律回 `updated_at` 供日後加偵測）。
