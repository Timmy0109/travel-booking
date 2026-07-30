# 設計交接文件 — UI／UX 整體重新設計（給 claude-design）

> 交接日期：2026-07-28。對應 `TODOS.md` P2。
> 目前功能已完成到區塊 2（登入、基礎資料、客人報名表主表），前端為**功能骨架版**，
> 視覺／版面刻意未打磨，交由本次設計一次到位。
>
> **⭐ 視覺方向與規範已定案（2026-07-30）：見 `docs/設計規範-UI.md`（P1 靛藍 Indigo ＋ 主表方案乙）。**
> 本檔提供頁面/元件清單與硬性約束；`設計規範-UI.md` 提供色票、造型基準、主表 IA 與各頁準則。
> 主表 IA 以規範文件的**方案乙**為準（金額摘要留表內、詳細金額進 dialog），取代本檔 §4/§5 的舊描述。

---

## 1. 這是什麼系統

旅遊銷售業者的**內部管理系統**（目前僅一位使用者、無客戶端登入）。繁體中文、桌機優先、
需可在手機瀏覽器做日常查詢與收款登記。核心是一張「客人報名表」主表：所有訂單填在這張大表，
一頁看全、格內直接編輯，其他視圖從它衍生。

## 2. 硬性約束（設計與實作都必須遵守）

1. **不得更動後端 API 端點與回應形狀**（`OrderResource` 等）、**不得更動 Pinia store 的方法簽名與 state 結構**。
   重設計**只動呈現層**（template／樣式／元件組合），資料流與業務邏輯不碰。
2. **金額一律後端算、前端只顯示**（加千分位，如 `12,345`）。前端不得做任何金額計算。
3. **日期一律 `YYYY-MM-DD`**；出發日期已用 Vuetify `VDateInput`（labs，已於 `plugins/vuetify.js` 註冊）。
4. **禁用展開列（expandable row）**——這是 v1 歸零的主因，主表明細一律格內或側面板，不展開。
5. 技術棧固定：**Vue 3（`<script setup>`）+ Vuetify 3.7 + Pinia + Vue Router + Vite**。
   不新增重量級第三方套件（需要時先說明理由）。
6. **既有 Vitest 為回歸網**（5 檔 17 案），重設計後須維持綠。若改動元件結構，
   對應 spec 的**選擇器**可調整，但**斷言的行為**（例：EditableCell 存值 emit save、取消呼叫 cancelOrder）要保住。
7. 驗證指令（在容器內）：`./vendor/bin/sail npm run test`、`./vendor/bin/sail npm run build`。

## 3. 頁面與元件清單（現況）

### 路由（`frontend/src/router/index.js`）
| 路徑 | name | 元件 | 說明 |
|---|---|---|---|
| `/` | `home` | `MasterTableView` | 登入後首頁＝主表 |
| `/orders` | `master-table` | `MasterTableView` | 同上（導覽入口） |
| `/login` | `login`（public） | `LoginView` | 登入頁 |
| `/settings/basic-data` | `basic-data` | `BasicDataView` | 旅行社／窗口設定 |

- **`HomeView.vue`＝孤兒**（主表取代後未被路由）→ 本次可**刪除**。

### Views（`frontend/src/views/`）
- **`LoginView.vue`** — 極簡登入（email／密碼／記住我）。
- **`MasterTableView.vue`** — 主表（**本次重點**，見 §4）。
- **`BasicDataView.vue`** — 兩欄：左旅行社清單、右該社窗口清單；打字相似提示、兩步新增、行內改名/刪除。

### Components（`frontend/src/components/`）
- **`EditableCell.vue`** — 格內編輯核心：`type`＝text/number/date；顯示模式點擊進編輯，
  number 加千分位右對齊，date 用 `VDateInput`，emit `save`（新值；date 存 `YYYY-MM-DD`）。
- **`EntityPickerDialog.vue`** — 歸戶／旅行社／窗口的「選既有或新建」對話框（含 `SimilarNameHint`）。
- **`ExtrasPanel.vue`** — 額外費（fee）/ 成本（cost）明細小面板，名目＋金額、分類加總、增刪。
- **`NewOrderDialog.vue`** — 新增訂單彈窗（客人歸戶＋旅行社/窗口＋三型 9 欄＋狀態/流程）。
- **`SimilarNameHint.vue`** — 相似名稱提示（`v-alert` warning，「可能重複：…」）。

### Stores（`frontend/src/stores/`，**介面不可改**）
- `auth`（user／login／logout／fetchUser）、`ui`（success／error snackbar）、
  `basicData`（旅行社/窗口 CRUD＋搜尋）、
  `orders`（`fetchOrders`/`createOrder`/`patchOrder`/`cancelOrder`/`deleteOrder`/`addExtra`/`updateExtra`/
  `deleteExtra`/`searchCustomers`/`createCustomer`/`fetchWorkflowStatuses`/`createWorkflowStatus`/
  `updateWorkflowStatus`/`deleteWorkflowStatus`/`setFilter`/`setSort`；state：orders/filters/sort/loading/
  workflowStatuses/customerSuggest）。
- 其他：`constants/order.js`（狀態六選項）、`utils/date.js`（Date↔YYYY-MM-DD）、`plugins/vuetify.js`（主題／VDateInput）。

## 4. 主表 `MasterTableView`（設計重點）

### 現況
- 頂部工具列：全域搜尋、狀態多選篩選、出發日起/迄（VDateInput）、旅行社篩選、清除篩選、
  「作業流程」管理鈕、「新增訂單」鈕。
- 表身：**自建 `<table>` ＋ CSS `position:sticky` 凍結左三欄**（出發日／訂單編號／客人），全欄橫向捲動。
- 欄位順序：出發日｜訂單編號｜客人｜旅行社｜訂單業務｜團號｜目的地｜大人(數/客報/NET)｜
  不佔(數/客報/NET)｜嬰兒(數/客報/NET)｜狀態｜作業流程｜額外費/成本｜**應收｜應付｜利潤**｜取消｜備註。
  （**已收/未收/未付**欄於區塊 3 加入，目前回 null。）
- 互動：金額/人數/備註/目的地/團號＝`EditableCell` 格內即存；出發日＝日曆；狀態＝固定六選項下拉；
  作業流程＝下拉；歸戶（客人/旅行社/窗口）＝點擊開 `EntityPickerDialog`；額外費＝開含 `ExtrasPanel` 的對話框；
  取消＝切換（取消列變灰、利潤顯示 0）。排序＝點欄頭（預設出發日舊→新）。

### 設計目標
- **資訊密度高但要好讀**：33+ 欄的大表，需清楚的欄群分隔（人數/客報/NET 三型分組、金額欄群、狀態欄群）、
  對齊（金額右對齊千分位）、凍結欄的層次（陰影/邊界）。
- **格內編輯體感一致**（見 §5 #3）：所有可編輯欄的「可編輯感」「編輯中」「儲存中/失敗」狀態視覺統一。
- **取消列**：灰化但仍可讀、可篩。
- **手機**：可橫向捲動查詢；工具列在小螢幕收合合理。

## 5. 明確的驗收回饋（本次要解掉）

- **#1 新增訂單改內嵌 autocomplete**：`NewOrderDialog` 的**客人／旅行社／窗口**目前是
  「文字框＋候選清單」與「另開 `EntityPickerDialog`」。改成**內嵌 `v-autocomplete`（打字即搜尋下拉）**，
  三者體驗一致；仍要保留「找不到→可新建」與相似提示（防重複建檔）。
  （資料來源：客人 `store.searchCustomers`／`createCustomer`；旅行社/窗口 `basicData` 搜尋/建檔。）
- **#3 主表滿版＋格內編輯一致**：主表整體**滿版**（目前寬度受容器/表格 wrap 限制）；
  金額/文字/狀態/流程/歸戶/日期的**點擊編輯視覺與互動統一**。
- **日期元件視覺**：`VDateInput` 已導入（顯示 `yyyy-mm-dd`），視覺與觸發方式可再打磨。
- **凍結欄體驗**：目前 CSS sticky 自建，可優化（陰影、捲動時的層次、欄寬）。

## 6. 統一設計語言（建議產出）

- 色彩（主色/輔色/狀態色：取消灰、利潤正/負、警示）、字級與間距尺標、卡片/表格/輸入元件樣式、
  淺色為主（`plugins/vuetify.js` 目前 `defaultTheme: 'light'`；深色可選）。
- 套用範圍（依重要序）：**主表 → 新增彈窗 → 基礎資料頁 → 登入頁 → App bar/導覽**。

## 7. 交接後工作方式

1. 只改 template／樣式／元件組合；**不動** API、store 方法、業務計算。
2. 邊改邊跑 `sail npm run test`／`sail npm run build` 保持綠；行為斷言不可破。
3. 每個頁面/元件改完可先 commit（沿用專案「階段性完成即 commit」慣例）。
4. 完成後請使用者實機驗收（桌機＋手機），再併回 main。

## 8. 資料參考：主表每列的形狀（唯讀，勿改）

```jsonc
{
  "id", "order_no",                       // TTR{yy}-{4位流水}
  "depart_date",                          // YYYY-MM-DD
  "destination", "group_code",
  "agency": {"id","name"} | null,
  "agency_contact": {"id","line_name"} | null,
  "customer": {"id","name"},
  "workflow_status": {"id","name"} | null,
  "adult_qty","no_bed_qty","infant_qty",  // 三型人數
  "adult_sell","no_bed_sell","infant_sell", // 三型客報
  "adult_net","no_bed_net","infant_net",  // 三型 NET
  "status",                               // 六選項：詢價中/收訂金中/已付訂金/請收尾款/已付尾款/退款中
  "cancelled",                            // 取消旗標
  "notes", "updated_at",
  "extras": [{"id","kind":"fee|cost","name","amount"}],
  "calc": {"receivable","payable","profit","paid":null,"unpaid_balance":null,"unpaid_agency":null}
}
```
> `calc` 由後端 `OrderCalculator` 算好，前端只顯示。`paid/unpaid_*` 於區塊 3（對帳金流）填入。
