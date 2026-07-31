# Handoff: 旅遊報名管理系統 UI 重新設計（Vue 3 + Vuetify 3）

> 交付對象：Claude Code（在 `Timmy0109/travel-booking` repo 內實作）
> 產出日期：2026-07-31 · Fidelity：**Hi-fi**（色票／字級／間距／互動皆為定案值）

---

## 1. 這份 bundle 是什麼

`旅遊報名管理系統 Vuetify.dc.html` + `vuetify-app.js` 是**設計參考原型**，不是生產程式碼。
它是用 CDN 版 Vue 3.5 + Vuetify 3.7 寫成的單檔 demo（含假資料、無 API 呼叫），
用途是把「畫面長相＋互動＋元件選型」定案。

實作方式：**在既有 `frontend/src` 專案內重建**（Vue 3 + Vuetify + Pinia + vue-router，見 `frontend/package.json`），
沿用專案既有的 store（`stores/orders.js`、`stores/basicData.js`）與 API 層，
**不要**把原型的 `vuetify-app.js` 直接搬進 repo。

原型與 repo 的畫面對應見 repo 根目錄 `github.md` 的 Screen map。

---

## 2. 欄位驗證結果（原型 ↔ 後端 API）

驗證來源：`app/Http/Resources/OrderResource.php`、`app/Models/Order.php`、
`app/Services/OrderCalculator.php`、`app/Services/OrderNumberGenerator.php`、
`app/Http/Requests/Order/*`、`app/Http/Controllers/Api/V1/*`、`routes/api.php`、
`frontend/src/constants/order.js`。

### 2.1 一致（可直接用）

| 畫面欄位 | API 欄位 | 備註 |
|---|---|---|
| 出發日 | `depart_date` | 後端已格式化為 `Y-m-d`，前端日期選擇器 v-model 同格式 |
| 訂單編號 | `order_no` | 唯讀，後端產號 |
| 客人 | `customer.name` / `customer_id` | |
| 行程 | `destination` | |
| 團號 | `group_code` | |
| 旅行社 | `agency.name` / `agency_id` | |
| 窗口 | `agency_contact.line_name` / `agency_contact_id` | **是 `line_name`，不是 `name`** |
| 狀態 | `status` | 自由字串；選項基底 `ORDER_STATUSES`（6 值），取消為獨立旗標 |
| 流程 | `workflow_status.name` / `workflow_status_id` | |
| 應收客人 | `calc.receivable` | |
| 應付旅行社 | `calc.payable` | |
| 利潤 | `calc.profit` | 取消單恆 0 |
| 備註 | `notes` | |
| 已取消 | `cancelled` | boolean |
| 額外費用 | `extras[] {id, kind, name, amount}` | `kind` ∈ fee／cost，`amount` 整數 |

### 2.2 原型已修正（本次交付前修掉的算式錯誤）

1. **應付旅行社不含 cost**。後端 `payable = Σ(net×qty) + Σfee`；cost（自吸成本）只扣利潤。
   原型原本多加了 cost，已改正。
2. **已收／未收尾款一律顯示「—」**。`calc.paid`、`calc.unpaid_balance`、`calc.unpaid_agency`
   目前後端固定回 `null`（依賴 payments，區塊 3 才實作）。原型先前用比例假算，已移除。
3. **不預測下一個 order_no**。格式為 `TTR{yy}-{4 位流水}`（如 `TTR26-0001`），
   由後端 `OrderNumberGenerator` 產號，UI 只寫「由系統自動編號」。
4. **旅行社／流程欄不可排序**（見 2.3 第 2 點）。
5. **搜尋範圍收斂為後端一致**：只查 order_no／group_code／客人／出發日（原本多查了行程與旅行社）。
6. **旅行社改變時窗口自動重設**為新旅行社的窗口（agency_contact_id 必須隸屬該 agency）。
7. **未知 status 字串不再噴錯**：畫面用 fallback 中性色，對應「舊資料匯入可能有清單外的值」。

### 2.3 實作時必須改掉原型行為的地方

1. **三型 9 欄要攤平**。原型為方便用了 `adult: [qty, sell, net]` 陣列；
   API 是 9 個獨立整數欄：`adult_qty|no_bed_qty|infant_qty`、
   `adult_sell|no_bed_sell|infant_sell`、`adult_net|no_bed_net|infant_net`（皆 `min:0` 整數）。
2. **排序改 server-side**。`GET /orders?sort_by=&sort_dir=`，白名單只有
   `depart_date, order_no, destination, group_code, status, cancelled, created_at, updated_at`。
   → 「旅行社／窗口」「流程」「金額三欄」表頭**不可點排序**（要支援得先改後端）。
3. **篩選改 query 參數**：`status`（可多值，陣列或逗號分隔）、`date_from`、`date_to`、`agency_id`、`q`。
   原型的日期區間選擇器輸出 `from/to` 兩個 `Y-m-d`，直接對應 `date_from/date_to`。
4. **搜尋範圍不同**。後端 `q` 只查 `order_no`、`group_code`、`depart_date`、`customer.name`；
   原型另外查了 destination／agency／contact。二擇一：
   (a) 前端 placeholder 改為「搜尋訂單編號／團號／客名／出發日」（原型已是此文案，維持即可）；
   (b) 若要含行程與旅行社，需後端 `OrderController@index` 增加 orWhere/orWhereHas。**建議 (a)**。
5. **取消／復原走專用端點**：`POST /orders/{order}/cancel` body `{ cancelled: boolean }`，
   不是 PATCH。回傳該列最新形狀（含重算 calc），直接覆寫 store 內該筆。
6. **新增訂單的歸戶**：
   - 客人：`customer_id` 或 `customer_name` 二擇一（後端會建新客人）。
   - 旅行社／窗口：**只接受既有 id**（`exists` 驗證）。原型的 combobox 允許現場打新名字 →
     實作時要先 `POST /agencies`（或 `POST /agencies/{agency}/contacts`）取得 id 再帶入，
     或把該欄改為只能選既有值 + 「新增旅行社」入口。
   - 窗口下拉必須依已選旅行社載入 `GET /agencies/{agency}/contacts`。
7. **相似名稱提示用後端**。`GET /customers?q=`、`GET /agencies?q=`、`GET /agencies/{agency}/contacts?q=`
   都回 `{ data: { items, exact, similar } }`（`SimilarityMatcher`）。原型是前端土法比對，不要照抄。
8. **刪除保護**：旅行社、窗口、作業流程被訂單引用時後端回 **409** 並帶中文 message
   （如「此作業流程已被訂單使用，不可刪除」）。UI 要顯示後端 message，不要自己造字串。
9. **無分頁**：`GET /orders` 目前 `->get()` 回全量、無 meta。列數成長後再議（虛擬滾動或後端分頁）。
10. **作業流程有 `sort` 欄位**（`PUT /workflow-statuses/{id}` 可改 `name`／`sort`）。
    原型只畫了拖曳把手未實作；若要拖曳排序，拖完逐筆 PUT `sort`。
11. **狀態選項**：以 `ORDER_STATUSES` 為基底，**併入資料中實際出現過的其他字串**（舊資料匯入可能有別的值），
    避免下拉選不到現值。

---

## 3. API 對照（畫面動作 → 端點）

全部掛在 `/api/v1`，除 `/ping`、`/login` 外皆需 Sanctum SPA 登入。

| 畫面動作 | 端點 |
|---|---|
| 登入／登出／取當前使用者 | `POST /login`、`POST /logout`、`GET /user` |
| 主表載入（含篩選排序） | `GET /orders?q=&status[]=&date_from=&date_to=&agency_id=&sort_by=&sort_dir=` |
| 訂單編輯儲存（單欄或多欄） | `PATCH /orders/{order}` |
| 取消／復原訂單 | `POST /orders/{order}/cancel` |
| 建立訂單 | `POST /orders` |
| 刪除訂單 | `DELETE /orders/{order}` |
| 額外費用新增／改／刪 | `POST /orders/{order}/extras`、`PUT /order-extras/{id}`、`DELETE /order-extras/{id}`（皆回訂單最新形狀） |
| 旅行社 CRUD | `GET|POST /agencies`、`PUT|DELETE /agencies/{agency}` |
| 窗口 CRUD | `GET|POST /agencies/{agency}/contacts`、`PUT|DELETE /agency-contacts/{id}` |
| 客人清單／建立 | `GET /customers?q=`、`POST /customers` |
| 作業流程 CRUD | `GET|POST /workflow-statuses`、`PUT|DELETE /workflow-statuses/{id}` |

金額一律後端算、前端只加千分位顯示（`Number.toLocaleString('en-US')`，利潤加 `+`／`−` 前綴）。

---

## 4. 畫面規格

### 4.1 App bar（`v-app-bar`）
- 高 60px、`flat` `border`、背景 `surface` #FFFFFF。
- 左：`v-avatar` 32px `rounded="lg"` primary 底 + `mdi-airplane`；標題 15.5px/700。
- 導覽用 `v-tabs`（`rounded="pill"`）：客人報名表／基礎資料，color primary。
- 右：`v-chip variant="tonal" color="primary"`（頭像 + 使用者名）＋ `v-btn icon="mdi-logout" variant="text" color="error"`。

### 4.2 主表工具列（單列 `d-flex flex-wrap ga-2`，全部 `density="compact"` `variant="outlined"`）
1. 搜尋 `v-text-field`（`prepend-inner-icon="mdi-magnify"`、clearable、max-width 320px）。
2. 狀態 `v-select multiple chips closable-chips`；`#selection` 只顯示第 1 個 chip，其餘顯示「+N」。
3. **出發日期區間**：唯讀 `v-text-field`（`mdi-calendar-range-outline`、clearable、max-width 250px）
   ＋ `v-menu` ＋ `v-date-picker multiple="range" hide-header show-adjacent-months`；
   顯示格式 `YYYY-MM-DD → YYYY-MM-DD`，取排序後首尾寫回 `date_from/date_to`。
   （`v-date-input` 目前仍是 Vuetify labs 元件、未進瀏覽器 bundle；專案走 npm build 時可改用
   `import { VDateInput } from 'vuetify/labs/VDateInput'` 取代這組合。）
4. 旅行社 `v-select`（clearable，label「全部旅行社」）→ `agency_id`。
5. 「清除篩選」`v-btn variant="text" color="primary"`。
6. 右側：`v-btn variant="tonal"`「作業流程」（`mdi-cog-outline`）、`v-btn color="primary"`「新增訂單」（`mdi-plus`）。

### 4.3 主表卡片
- `v-card rounded="lg" border flat`；卡頭 `v-toolbar color="surface" density="comfortable"`：
  標題「客人報名表」15px/700 ＋「共 N 筆」caption ＋ 右側提示「點任一列開啟訂單編輯」＋
  `v-checkbox`「隱藏已取消」（compact、hide-details）。
- 表格 `v-table fixed-header fixed-footer :density height="calc(100vh - 268px)"`。
- **固定版面**：`table-layout:fixed`、`td/th padding:0 8px`、內文 12.5px、副行 11px、表頭 11.5px。
  欄寬：出發日 88 / 訂單客人 128 / 行程團號 auto / 旅行社窗口 auto / 狀態 96 / 流程 76 /
  應收 84 / 應付 84 /（已收 78・未收尾款 88）/ 利潤 90 /（備註 auto）。無操作欄。
- 兩行式儲存格：主行（訂單號 600 粗、行程、旅行社）＋副行（客人、團號、窗口）`text-truncate`。
- 金額欄：右對齊、`font-variant-numeric:tabular-nums`、底色 #FCFCFD、群組左右框線 #E3E7EC；
  利潤 700 粗，正 #15803D／負 #C0392B／零 #3A4453。
- 狀態欄 `v-chip size="small" variant="tonal"`，色見 §6；取消單用 grey。
- 取消列：整列底色 #F2F3F5、文字 #94A3B8、利潤顯示 0。
- `tfoot` 合計列（sticky）：「合計（N 筆）」＋應收／應付／利潤合計，利潤 800 粗。
- 空狀態：`v-sheet` + `mdi-file-search-outline` 34px #CDD4DD ＋「沒有符合條件的訂單」＋清除篩選鈕。
- 點列（`cursor:pointer`）開啟訂單編輯 dialog。

### 4.4 訂單編輯 dialog（`v-dialog max-width="900" scrollable`）
- 標題列 `v-toolbar color="primary"`（白字）：「訂單編輯」16.5px/700 ＋副行 `order_no · 客人 · 旅行社`（opacity .78）
  ＋狀態 chip（該狀態底色、深色字）＋ `v-btn icon="mdi-close" variant="text"`。
- 內容 `v-row dense`：出發日期（日期選擇器）／目的地／團號／客人／旅行社 `v-select`／窗口 `v-select`；
  第二列：**狀態 `v-select`（7 欄寬）**＋作業流程 `v-select`（5 欄寬）；再一列 `v-textarea` 備註 2 行。
- 「人數／客報／NET」：`v-card variant="outlined"` 內 `v-table density="compact"`，
  3 列（大人／不佔床／嬰兒）× 3 個 `v-text-field type="number" reverse density="compact" hide-details`。
- 「額外費用／成本」：`v-list` 每列 = kind chip（點擊切換 fee／cost，fee=info、cost=warning）
  ＋名目 ＋金額（tabular-nums）＋刪除 `v-btn color="error"`；空狀態 `v-sheet border`「尚無額外費用」。
  新增列：kind 切換鈕（`variant="outlined"` + `mdi-swap-horizontal`）＋名目 ＋金額 ＋「新增」primary。
- 底部 `v-card-actions`（底色 #FAFBFC）：**最左為「取消訂單」`v-btn variant="outlined" color="error"`
  （已取消時為 `variant="tonal"` 灰底「復原訂單」＋`mdi-restore`），接 `v-divider vertical` 與金額三欄隔開**，
  中段應收／應付／利潤（caption + 數字，利潤 17px/800 上色），右側「儲存」primary large。

### 4.5 新增訂單 dialog（`v-dialog max-width="880" scrollable`）
- 標題列同上，副行「訂單編號由系統自動編號」。
- 歸戶三欄 `v-combobox`：客人（`mdi-account-outline`，下方 `v-alert type="warning" variant="tonal"` 顯示相似名）、
  旅行社（`mdi-domain`）、窗口（`mdi-account-tie-outline`，未選旅行社時 disabled）。
- 分隔線後：出發日期／目的地／團號；三型 9 欄表格同 §4.4；狀態＋作業流程；備註。
- 底部：左側 hint（未填齊時「請填客人、旅行社與出發日期」）、右側「取消」text ＋「建立訂單」primary（未填齊 disabled）。

### 4.6 作業流程管理 dialog（`v-dialog max-width="460"`）
- 標題列 primary。`v-list`：拖曳把手 `mdi-drag-horizontal-variant` #CDD4DD ＋名稱 ＋「N 筆」＋改名／刪除。
- 改名為 inline `v-text-field`（autofocus、Enter 儲存）＋儲存／取消鈕。
- 底部新增列 ＋ 註記「使用中的流程無法刪除（後端回 409）」。

### 4.7 基礎資料
- 兩張 `v-card rounded="lg" border` 並排（`v-col cols="12" md="6"`），max-width 1180px。
- 左：旅行社（`mdi-domain` primary）— 搜尋、新增列（`v-alert warning` 顯示可能重複）、
  `v-list` 每列 `:active` 標示選取、副行「N 位窗口 · N 筆訂單」、改名／刪除／`mdi-chevron-right`。
- 右：訂單業務窗口（`mdi-account-tie-outline`）— 標題帶「— 已選旅行社」、搜尋、新增、
  `v-list` 每列 `v-avatar` 首字 + 名稱 + 「N 筆訂單」+ 改名／刪除；空狀態「此旅行社尚無窗口」。

### 4.8 登入
- 置中 404px 欄：`v-avatar` 52px primary + `mdi-airplane`、標題 h6/700、副標 caption。
- `v-card rounded="lg" border` pa-6：Email（`mdi-email-outline`）、密碼（`mdi-lock-outline` +
  `append-inner` 眼睛切換）、`v-checkbox`「記住我」、`v-btn block size="large" color="primary"`「登入」。

---

## 5. 互動與狀態

- 篩選、搜尋、排序、隱藏已取消 → 都應轉為 `GET /orders` 參數（debounce 搜尋 300ms）。
  「隱藏已取消」後端無對應參數，可前端過濾或請後端加 `exclude_cancelled`。
- 任何寫入成功 → `v-snackbar`（bottom、timeout 2200ms）：新增/儲存 深色、取消訂單 warning、
  復原 success、409 或驗證失敗 error（顯示後端 message）。
- 訂單編輯 dialog 目前原型是即時改本地物件；實作建議：本地暫存 → 按「儲存」發一次 `PATCH`；
  「取消訂單」則立刻打 cancel 端點並更新該列。
- extras 的增／刪／切換 kind 都會回傳訂單最新形狀 → 直接以回應覆蓋該筆，勿前端自算。
- 載入狀態：主表用 `v-skeleton-loader` 或 `v-table` + `v-progress-linear indeterminate`；
  dialog 儲存鍵用 `:loading`。

---

## 6. Design tokens

| 用途 | 值 |
|---|---|
| primary | #4F46E5（hover #4338CA、深 #312E81、淺底 #EEF0FE） |
| 背景／卡面 | #F5F6F8 / #FFFFFF |
| 框線 | #E3E7EC（表頭底 #FAFBFC、金額欄底 #FCFCFD、金額表頭 #F3F4F7） |
| 文字 | 主 #1D2530、次 #3A4453、弱 #667085、極弱 #94A3B8 |
| 取消列 | 底 #F2F3F5、字 #94A3B8 |
| 正/負金額 | #15803D / #C0392B（已收 #0F766E、未收 #C2410C） |
| 狀態色（chip 底／字） | 詢價中 #EEF1F5/#475569、收訂金中 #E0F2FE/#0369A1、已付訂金 #E0E7FF/#4338CA、請收尾款 #FEF3C7/#B45309、已付尾款 #DCFCE7/#15803D、退款中 #FCE7F3/#BE185D |
| Vuetify theme | primary #4F46E5、error #C0392B、success #15803D、warning #B45309、info #0369A1 |
| 圓角 | 卡片／dialog `rounded="lg"`（8px）、chip pill、表格內欄位 compact 預設 |
| 字級 | 表格內文 12.5px／副行 11px／表頭 11.5px；卡頭 15px/700；dialog 標題 16.5px/700；利潤 17px/800 |
| 間距 | 工具列 `ga-2`、卡片內距 `pa-6`（dialog）／`pa-5`（主表容器）、表格 cell padding 0 8px |
| 元件預設 | `VTextField/VSelect/VCombobox/VTextarea`：`variant="outlined" density="comfortable" hideDetails="auto"`；`VBtn variant="flat"` |
| 字體 | "PingFang TC","Microsoft JhengHei","Noto Sans TC", system-ui |
| 圖示 | @mdi/font 7.4.47（專案已用 mdi） |

---

## 6.5 全流程測試紀錄（2026-07-31，交叉資料）

原型以程式化互動實測，全數通過：

| 項目 | 結果 |
|---|---|
| 搜尋（客名／訂單號／團號／出發日） | 陳→2 筆、TTR26-0121→1 筆；行程關鍵字→0 筆（與後端 q 範圍一致） |
| 狀態多選 | 詢價中＋退款中→4 筆；再疊搜尋「許」→1 筆 |
| 日期區間 | 2026-09-01～10-31→6 筆；再疊旅行社「雄獅旅遊」→1 筆 |
| 隱藏已取消 | 12→11 筆 |
| 排序 | 出發日 asc／desc 切換正確；訂單號排序正確；旅行社／流程／金額欄不可點 |
| 清除篩選 | q／狀態／旅行社／日期全歸零 |
| 訂單編輯 | 開啟正確；改狀態→標題 chip 連動；改旅行社→窗口重設；人數 2→5 應收 99,200→245,600 |
| 金流算式 | 加 cost 1,000：應付不變、利潤 −1,000；切為 fee：應收＋1,000 且應付＋1,000（pass-through） |
| 取消／復原 | 列灰化、利潤歸 0、snackbar 文案與色正確 |
| 新增訂單 | 相似客名提示（陳美琳、陳玫玲）；旅行社→窗口連動；換旅行社→窗口清空；建立後新列置頂、編號 TTR26-0161、金流正確 |
| 作業流程 | 新增／改名／刪除正常；刪除使用中→error snackbar（對應 409） |
| 基礎資料 | 旅行社搜尋／新增（相似提示）／改名／刪除；刪除有訂單的旅行社→error snackbar；窗口 CRUD 正常；切換旅行社→窗口清單連動 |
| 登入／登出 | 登出隱藏 app bar、顯示 3 個欄位；登入回主表、app bar 回復 |
| 欄位開關 | 結算欄開→11 欄且已收／未收顯示「—」；備註欄開→10 欄；兩種情況皆無左右滾動（855 = 容器寬） |
| Console | 無錯誤 |

---

## 7. Assets

無圖片資產。全部圖示為 Material Design Icons（`mdi-*`）。

---

## 8. 檔案

| 檔案 | 說明 |
|---|---|
| `旅遊報名管理系統 Vuetify.dc.html` | 原型入口（載入 Vue/Vuetify CDN + 樣式覆寫；含密度／結算欄／備註欄三個開關） |
| `vuetify-app.js` | 原型全部畫面與假資料（Vue 選項式 API，含 `date-field`／`date-range-field` 兩個自製日期元件） |
| `旅遊報名管理系統 Redesign.dc.html` | 前一版手刻 HTML 原型（視覺基準，保留對照用） |

實作前請先讀 repo 的 `docs/設計規範-UI.md`（色票與主表 IA 定案）與 `docs/設計交接-UI重新設計.md`（硬性約束與驗收回饋）。
