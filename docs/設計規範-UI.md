# 設計規範 — UI 視覺與主表資訊架構（給 claude-design 實作）

> 定案日期：2026-07-30。與 `docs/設計交接-UI重新設計.md`（頁面/元件清單、硬性約束）**搭配閱讀**。
> 視覺參考（草案，含配色/語意色/主表兩案 mock）：
> https://claude.ai/code/artifact/ee52cab4-a8c2-483b-9a8f-8e26cbb01664
> 方向：**寬鬆友善卡片風、俐落、先只做淺色**。配色 **P1 靛藍 Indigo**、主表 **方案乙**。

---

## 0. 硬性約束（重申，務必遵守）
- **只動呈現層**：不改後端 API 端點/回應形狀、不改 Pinia store 方法簽名與 state 結構。
- **金額後端算前端只顯示**（千分位、`tabular-nums`）；日期 `YYYY-MM-DD`（`VDateInput` 已導入）。
- **禁用展開列**；金額明細用 **dialog**（≠ 展開列）。
- Vue 3 `<script setup>` + Vuetify 3.7 + Pinia；不新增重量級套件。
- **既有 Vitest 17 案為回歸網**，重設計後維持綠（選擇器可調、行為斷言不可破）。
- 繁體中文；桌機優先、手機可查詢/捲動。

## 1. 色彩 Token

### 主色（P1 靛藍 Indigo）— 只用於「動作/品牌」，不與財務語意色混用
| 角色 | 值 |
|---|---|
| primary | `#4F46E5` |
| primary-hover | `#4338CA` |
| primary-soft（淡底/hover 底） | `#EEF0FE` |
| primary-ink（深） | `#312E81` |

### 中性（冷調 slate）
| 角色 | 值 |
|---|---|
| background | `#F5F6F8` |
| surface | `#FFFFFF` |
| surface-2（表頭/淡底） | `#FAFBFC` |
| ink（主文字） | `#1D2530` |
| ink-soft（次文字/應收應付） | `#3A4453` |
| muted（輔助/佔位） | `#667085` |
| line（細分隔線） | `#E3E7EC` |
| line-strong（控件邊框） | `#CDD4DD` |

### 財務語意色（與主色分離，數字一眼看好壞）
| 語意 | 值 | 用法 |
|---|---|---|
| 利潤（正）/賺錢 | `#15803D` | 綠、加粗；可加 `+` 號 |
| 利潤（負）/賠錢 | `#C0392B` | 紅、加粗；`−` 號 |
| 應收客人 / 應付旅行社 | `#3A4453` | 中性墨（僅總額，無好壞） |
| 未收 / 未付（欠款，區塊 3） | `#C2410C` | 橙＝該追款/該付 |
| 已收 / 已付（結清，區塊 3） | `#0F766E` | 藍綠＝完成（與利潤綠區隔） |
| 取消 | `#94A3B8` | 整列灰化、利潤顯示 0 |

### 訂單狀態 chip（六階段，生命週期色階；`背景 / 文字`）
| 狀態 | 背景 | 文字 |
|---|---|---|
| 詢價中 | `#EEF1F5` | `#475569` |
| 收訂金中 | `#E0F2FE` | `#0369A1` |
| 已付訂金 | `#E0E7FF` | `#4338CA` |
| 請收尾款 | `#FEF3C7` | `#B45309` |
| 已付尾款 | `#DCFCE7` | `#15803D` |
| 退款中 | `#FCE7F3` | `#BE185D` |

### Vuetify 主題建議（`plugins/vuetify.js`）
```js
theme: { defaultTheme: 'light', themes: { light: { colors: {
  background:'#F5F6F8', surface:'#FFFFFF',
  primary:'#4F46E5', secondary:'#64748B',
  success:'#15803D', warning:'#B45309', error:'#C0392B', info:'#0284C7',
}}}}
```
> 財務語意色與狀態 chip 色**另存為 CSS 變數或小工具**（勿全靠 Vuetify success/error，以免與其他用途衝突）。

## 2. 造型基準（寬鬆友善卡片風）
- **圓角**：卡片 `16px`、控件（輸入/按鈕）`10px`、chip 藥丸 `999px`。
- **密度**：Vuetify 控件 `density="comfortable"`；表列高約 `48px`。
- **間距**：卡片內距 `20–24px`、區塊間距 `32–48px`、控件間 `8–12px`。
- **陰影**：柔和兩層（`0 1px 2px rgba(16,24,40,.04), 0 8px 24px rgba(16,24,40,.06)`）。
- **字體**：繁中系統字堆疊（PingFang TC／Microsoft JhengHei／Noto Sans TC／system-ui）；
  標題靠字級字重建立層級；金額 `font-variant-numeric: tabular-nums` 右對齊。
- 主要動作用 primary 實心鈕；次要用外框/文字鈕；破壞性（取消/刪除）用 error 但克制。

## 3. 主表資訊架構（方案乙 — 定案）

### 表內欄位（重點欄 ＋ 金額摘要）
凍結左三欄｜**出發日**｜**訂單編號**｜**客人**｜（以下可捲動）旅行社｜訂單業務(窗口)｜團號｜目的地｜
**狀態(chip)**｜作業流程｜**應收**｜**應付**｜**利潤**｜**明細(鈕)**｜取消｜備註。
- 應收/應付＝中性墨、右對齊千分位；**利潤**＝正綠負紅、右對齊。
- （區塊 3 上線後於摘要區再加 **已收/未收** 欄，用橙色標欠款。）
- 狀態＝彩色 chip（六色階，見 §1）；作業流程＝下拉（可管理）。
- **取消列**：整列灰化、利潤顯示 0、可用篩選隔離。
- 凍結欄捲動時加柔和右陰影分層。

### 金額明細 dialog（「明細 ▸」開啟）
把**詳細金額編輯**從主表移到每張訂單的 dialog（取代目前主表內的三型 9 欄格內編輯與獨立 extras 對話框）：
- **三型 9 欄**：大人／不佔床／嬰兒 × 人數／客報／NET，dialog 內格內編輯即存（呼叫既有 `patchOrder`）。
- **額外費／成本**：`ExtrasPanel`（fee 代收代付／cost 自吸，名目＋金額，增刪呼叫既有 `addExtra`/`deleteExtra`）。
- dialog 底部即時顯示 **應收／應付／利潤**（後端 `calc`，唯讀）。
- 存檔後主表該列的摘要金額同步更新（store 已回傳整列）。
> 資料流不變：dialog 用的是同一筆 order 與同一組 store action，只是**呈現位置**改到 dialog。

### 工具列
全域搜尋、狀態多選篩選、出發日起/迄（VDateInput）、旅行社篩選、清除篩選、「作業流程」管理、「新增訂單」。
排序＝點欄頭（預設出發日舊→新）。全部沿用既有 store（`setFilter`/`setSort`）。

## 4. 各頁準則
- **主表 `MasterTableView`**：滿版；表身包進圓角卡片；欄群（人數/客報/NET、金額）以淡底/留白分組；
  依 §3 方案乙。**格內編輯視覺一致**：所有可編輯欄有統一的「可編輯感 / 編輯中 / 儲存中/失敗」樣式。
- **新增訂單 `NewOrderDialog`（回饋 #1）**：客人／旅行社／窗口改**內嵌 `v-autocomplete`（打字即搜尋下拉）**，
  三者體驗一致；保留「找不到→可新建」與相似提示（防重複）。資料來源不變
  （客人 `searchCustomers`/`createCustomer`；旅行社/窗口 `basicData` 搜尋/建檔）。
- **金額明細 dialog**：見 §3。
- **基礎資料 `BasicDataView`**：兩欄卡片化、圓角、舒適間距；相似提示沿用。
- **登入 `LoginView`**：置中卡片、品牌感、primary 主鈕。
- **App bar / 導覽**：primary 底或白底＋primary 重點；「主表 / 基礎資料」入口清楚；使用者名＋登出。
- 刪除孤兒 `HomeView.vue`（主表已為首頁）。

## 5. 交接後工作方式
1. 先落 **主題 token（§1）＋ 造型基準（§2）**（一次讓全站換皮），再逐頁調整（主表→新增彈窗→基礎資料→登入→App bar）。
2. 只改 template／樣式／元件組合；不動 API、store、業務計算。
3. 邊改邊跑 `./vendor/bin/sail npm run test`／`./vendor/bin/sail npm run build` 保持綠。
4. 每頁改完可先 commit（沿用「階段性完成即 commit」）；完成後使用者實機驗收（桌機＋手機）再併回 main。

---

## ⭐ 互動模型改版 ＋ 審查修正（2026-07-31 定案；**取代上方 §3 方案乙**）

> 使用者於審查後裁定**採 claude-design 交付的新互動模型**。本節為權威，取代 §3「方案乙」。
> 據此更新 CLAUDE.md 核心原則 #1。實作前必讀 `docs/設計交付審查報告.md`（落差與風險）。

### 新互動模型（取代「格內編輯」）
- **主表列唯讀**：顯示重點欄（出發日/訂單編號/客人/旅行社/窗口/團號/目的地/狀態 chip/流程）
  ＋**應收/應付/利潤摘要（唯讀）**＋**取消快速切換欄**（見修正 #2）。
- **點任一列**開「**訂單編輯 dialog**」：承載全部欄位＋三型 9 欄＋extras＋取消＋金額。
  點列必須可鍵盤操作（`role="button"`／`tabindex`／`@keydown.enter`）。
- **金額一律唯讀、後端算**：dialog 內改欄位/9 欄/extras 皆**本地暫存**，按「儲存」一次送出
  （欄位/9 欄走 `PATCH /orders/{id}`；extras 走各自端點），完成後以回傳 `order.calc` 更新數字。
  **過程中不前端算金額、不即時預覽**（A2 定案：**存後更新**，不加後端 preview 端點）。
- **取消訂單為即時**：點取消/復原立即打 `POST /orders/{id}/cancel` 並更新該列。

### 保留與修正（實作必依，否則會把審查抓到的 bug 種回去）
1. **保留 vue-router**：app bar 分頁用 `:to`／router-link，勿用原型的 `screen` 變數＋v-tabs 切頁（否則 guard／登入 redirect／深連結全壞）。
2. **取消（一級旗標）**：主表**保留「取消/復原」快速切換欄**（守 CLAUDE.md 原則 #4，沿用 `cancel-toggle`→`store.cancelOrder`）；dialog 內也可取消。
3. **新增訂單歸戶**：客人/旅行社/窗口用**內嵌 `v-autocomplete`（打字搜尋既有）＋明確「新增」入口**，
   **不可用裸 `v-combobox` 現場打新名**（旅行社/窗口後端 `exists` 驗證，須先 `POST` 取 id 再帶入）。
   窗口清單用 dialog **local ref**，勿共用 `basicData` 全域 `contacts`（避免與基礎資料頁 cross-talk）。相似提示用後端 `GET ?q=`，勿前端土法比對。
4. **狀態欄/選單用 `v-combobox`** 並併入資料中實際出現過的值（匯入舊資料可能有清單外 status）；勿用固定 `v-select`（吃不下現值、一存洗掉）。
5. **出發日**沿用**兩個 `VDateInput`（起/迄）**綁 `date_from/date_to`（已註冊）；不新增自製 range 元件。
6. **建立訂單後 `fetchOrders()` 重抓**（勿只本地 push；否則「新列置頂」不成立、可能不符當前 filter/sort）。
7. **排序**只白名單欄可點（`depart_date/order_no/destination/group_code/status/cancelled/created_at/updated_at`）；旅行社/窗口/流程/金額欄表頭**不可點**（前端就擋）。
8. **隱藏已取消**＝前端過濾（後端無參數）；「共 N 筆」與 tfoot 合計一律用**過濾後**清單算。
9. **筆數統計**（N 位窗口/N 筆訂單/N 筆）：前端用全量 orders 分組算（或後端加 `withCount`）。
10. **已收/未收欄先隱藏**（後端恆 null；區塊 3 上線＋refund 沖減定案後再開）。
11. **extras 切換 kind** 要送全欄（`kind+name+amount`；後端全 required）。
12. **tfoot 合計**為**顯示層彙總**（非計算）；規格註明以免被當「前端算金額」bug（或日後後端 aggregate）。
13. **ui store**：snackbar 加 icon/timeout（新增/儲存深色、取消 warning、復原 success、409/驗證 error 顯示後端 message）。
14. **造型**：卡片/dialog 16px 圓角＋柔和兩層陰影、控件 comfortable/10px；主表可局部較密但須與全站協調。
15. **`github.md` 斷鏈**：README 引用不存在，改指向本檔與 `docs/設計交接-UI重新設計.md`。

### 測試（回歸網，不可掉覆蓋率）
- `MasterTableView.spec` 原「EditableCell 格內 save→patchOrder」「cancel-toggle→cancelOrder」兩案的**行為改變**：
  改測「**點列開訂單編輯 dialog**」「**dialog 儲存→patchOrder**」「**列/或 dialog 取消→cancelOrder**」，並為新 `OrderEditDialog` 補測。
- `EditableCell.vue` 若不再用於主表：其元件與 spec 可保留（供 dialog 內數字欄復用）或移除；勿留死碼假綠。

### 不變的硬約束（重申）
不改後端 API/回應形狀與 store 方法簽名；金額後端算前端只顯示；**禁展開列**；YYYY-MM-DD；繁中；Vuetify 3.7。
