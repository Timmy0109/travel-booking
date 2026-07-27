# 區塊 2 設計註記

## 資料表（欄位定案；金額 INTEGER、utf8mb4）

### orders（去正規化訂單主體）
| 欄 | 型別 | 說明 |
|---|---|---|
| id | bigint PK | |
| order_no | string unique | TTR{yy}-{4位流水}；新建自動編、匯入沿用舊碼 |
| depart_date | date **nullable** | 出發日期（區塊1.5：4 筆真實無日期，容錯） |
| destination | string | 旅遊目的地（可含「N日」） |
| group_code | string nullable | 團號（可空白） |
| agency_id | FK nullable | 下單旅行社（8 筆真實無旅行社，容錯）→ restrict 刪 |
| agency_contact_id | FK nullable | 訂單業務窗口（12 筆真實有社無窗口，容錯）→ restrict 刪 |
| customer_id | FK | 客人（歸戶） |
| adult_qty / no_bed_qty / infant_qty | int | 三型人數 |
| adult_sell / no_bed_sell / infant_sell | int | 三型客報 |
| adult_net / no_bed_net / infant_net | int | 三型 NET |
| status | string nullable | 固定選項：詢價中/收訂金中/已付訂金/請收尾款/已付尾款/退款中（可空；2026-07-27 增退款中） |
| workflow_status_id | FK nullable | 訂單流程（可自增下拉） |
| cancelled | bool default false | 取消獨立旗標（決策 7） |
| notes | text nullable | 備註 |
| timestamps | | created_at 供編號年份、排序 |

索引：order_no(unique)、depart_date、agency_id、customer_id、cancelled。

### order_extras
`order_id` FK cascade、`kind` enum('fee','cost')、`name` string、`amount` int、timestamps。

### customers
`name` string、`merged_into_id` FK self nullable（合併目標）、`note` nullable、timestamps。
歸戶：新建/改客名時用 `SimilarityMatcher` 比對既有 → 選既有或新建（防重複，事後可合併）。

### workflow_statuses
`name` string unique、`sort` int、timestamps。Seeder 建預設六種（決策 8）：
說資(未下)／客戶名單(未給)／客戶名單(補辦)／客戶簽證資料／TKT(未下)／已完成。

## OrderCalculator（app/Services/OrderCalculator.php；純計算、不落庫；Pest 全覆蓋）

輸入一筆 order（含 extras），回傳計算欄。**金額全整數。**
```
sumSell = Σ 三型 (sell × qty)
sumNet  = Σ 三型 (net  × qty)
sumFee  = Σ order_extras where kind=fee (amount)
sumCost = Σ order_extras where kind=cost (amount)

應收客人 receivable = sumSell + sumFee
應付旅行社 payable  = sumNet  + sumFee        // fee 對旅行社亦同增（決策 B）
利潤 profit         = cancelled ? 0 : (sumSell - sumNet) - sumCost
                    = cancelled ? 0 : Σ三型(sell-net)×qty - sumCost
```
> 利潤不含 fee（sumFee 兩邊相消）；無分潤佣金。取消單利潤恆 0（決策 4）。
> **已收/未收/未付**依賴 payments（區塊 3）；本區塊 API 這些欄回 null 並標記「待區塊3」。

Pest 必覆蓋：三型都計、嬰兒差價計入、fee 兩邊同增（利潤不變）、cost 扣利潤、
取消單利潤=0、空 extras、大額不溢位（INTEGER）。

## 主表前端（Approach A）

### Vuetify 3 缺口 → 自建
- **凍結欄**：`v-data-table` 僅支援 fixed-header，無凍結「欄」。左側基本欄（出發日/訂單編號/
  客人/旅行社）以 CSS `position: sticky; left` ＋ z-index 自建凍結；橫向捲動時保持可見。
- **格內編輯即存**：Vuetify 3 已移除 `v-edit-dialog`。自建 `EditableCell`：點擊→就地 input/select，
  blur 或 Enter→呼叫單欄 PATCH → 樂觀更新 + 失敗回滾 + snackbar。263 列不需虛擬捲動
  （虛擬捲動與 sticky 欄、鍵盤導航衝突）。
- **歸戶類欄**（旅行社/窗口/客人）：格內顯示名稱，點擊開小彈窗（打字相似提示→選既有/新建），
  不直接改文字，避免誤斷關聯。
- **額外費/成本**：格內顯示加總，點擊開明細小面板（名目＋金額清單，增刪即回填加總）。

### 篩選/排序/搜尋
- 欄頭排序（預設 depart_date 舊→新，含 created_at）；編輯中的列不即時跳位。
- 篩選列：狀態（多選）、日期區間、旅行社；全域搜尋框比對 order_no/group_code/客戶名/出發日。
- 取消訂單：`cancelled=true` → 列變灰、利潤顯示 0、可用篩選隔離。

### 新增訂單（彈窗）
彈窗表單：填 LineID/客名（即時歸戶相似提示）→ 選旅行社/窗口（打字自動建檔，重用區塊1）→
出發日/團名/團號/人數/客報/NET → 送出即回主表新列。order_no 後端自動編。

## API 形狀（/api/v1，皆 auth:sanctum）
- `GET /orders`（篩選/排序/搜尋 query；每列附 OrderCalculator 計算欄與 `updated_at`）
- `POST /orders`（彈窗新增；後端編 order_no；含客人歸戶 customer_id 或新建）
- `PATCH /orders/{order}`（格內單欄更新；回傳該列最新含計算欄）
- `POST /orders/{order}/cancel`、`DELETE /orders/{order}`
- `GET/POST/PUT/DELETE /orders/{order}/extras`
- `GET /customers?q=`（歸戶相似建議，重用 SimilarityMatcher）、`POST /customers`
- `GET /workflow-statuses`、`POST /workflow-statuses`（自增）
- 回應沿用 `{data:...}`。

## basic-data 參照保護（補區塊 1 遺留）
orders 建好後，agencies/agency_contacts 的 destroy 改為：被 orders 引用時回 409＋訊息
「此旅行社/窗口已有訂單，不可刪除」；未引用才可刪。補對應 Pest。
