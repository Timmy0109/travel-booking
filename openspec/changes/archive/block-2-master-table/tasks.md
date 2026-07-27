## 階段一：資料層＋金流引擎（先鎖對，Pest 綠才做 UI）✅

### 1. 資料表與模型
- [x] 1.1 migration `customers`（name、merged_into_id self FK nullable、note、timestamps）
- [x] 1.2 migration `workflow_statuses`（name unique、sort、timestamps）＋Seeder 預設六種
- [x] 1.3 migration `orders`（去正規化；order_no unique、FK nullable、索引 depart_date/cancelled）
- [x] 1.4 migration `order_extras`（order_id cascade、kind enum、name、amount、timestamps）
- [x] 1.5 Models＋factory：Order／OrderExtra／Customer（自參照）／WorkflowStatus

### 2. OrderCalculator（決策 9~11）
- [x] 2.1 receivable／payable／profit（fee 兩邊同增、cost 扣利潤、三型、取消 0；已收/未收/未付回 null）
- [x] 2.2 Pest 10 綠：三型/嬰兒/fee 同增/cost 扣/混合/取消/空 extras/不溢位/null 佔位

### 3. order_no 自動編號
- [x] 3.1 OrderNumberGenerator：TTR{建立年}-{每年 0001 流水}；唯一約束防撞
- [x] 3.2 Pest 7 綠：同年遞增、跨年重置、補零、指定年份

### 4. 主表 API（/api/v1，auth:sanctum）
- [x] 4.1 orders：index（篩選/排序/搜尋＋calc＋updated_at）、store（歸戶＋自動產號重試）、patch、cancel、destroy
- [x] 4.2 order_extras CRUD；customers 歸戶建議（SimilarityMatcher）＋store；workflow-statuses 讀取/自增
- [x] 4.3 Form Requests＋驗證（整數/必填/FK）；OrderResource pin 回應形狀
- [x] 4.4 Pest：建單 calc、格內 patch、取消歸零、篩選/搜尋、歸戶、workflow、extras 對 calc 影響

### 5. basic-data 參照保護（補區塊 1 遺留）
- [x] 5.1 agencies/agency_contacts destroy：被 orders 引用→409＋訊息；未引用可刪
- [x] 5.2 Pest：有訂單禁刪、無訂單可刪

## 階段二：主表前端（Approach A）✅

### 6. 主表骨架與資料
- [x] 6.1 Pinia store `orders`（清單/篩選/排序/搜尋、patch、新增、取消、extras、歸戶搜尋）
- [x] 6.2 `MasterTableView.vue`：全欄橫捲＋左三欄 sticky 凍結＋欄頭排序
- [x] 6.3 設為登入後首頁；App bar 入口

### 7. 格內編輯與歸戶
- [x] 7.1 `EditableCell`：金額/人數/日期/文字格內即存（千分位、Enter/blur、Esc 還原）
- [x] 7.2 歸戶類彈窗 `EntityPickerDialog`（旅行社/窗口/客人：相似提示→選既有/新建）
- [x] 7.3 `ExtrasPanel` 額外費/成本明細（fee/cost 分列加總、增刪連動 calc）
- [x] 7.4 狀態/流程格內下拉；取消訂單（列灰、利潤 0、可篩）

### 8. 篩選/搜尋/新增彈窗
- [x] 8.1 篩選列（狀態多選/日期區間/旅行社）＋全域搜尋
- [x] 8.2 `NewOrderDialog` 新增訂單（客人歸戶＋旅行社/窗口建檔＋9 欄；後端編號）
- [x] 8.3 Vitest：EditableCell 即存呼叫 patch、MasterTableView 渲染/取消（17 案綠）

## 9. 驗收
- [x] 9.1 `sail test`（Pest 102）＋ Vitest（17）＋ build 全綠；開發 DB 已 migrate＋seed 作業流程
- [x] 9.2 實機：建單／格內編輯／額外費／取消／狀態六階段／作業流程 CRUD／出發日 VDateInput 皆通過（2026-07-27 使用者驗收）
- [x] 9.3 使用者確認整體功能可用、同意收尾（2026-07-27）
- [x] 9.4 使用者驗收後 openspec archive 歸檔（order-calculator／master-table 併入 specs/）

## 驗收後追加（2026-07-27，功能非視覺）
- 訂單狀態六選項（+退款中）、預設詢價中、下拉只給固定選項
- 作業流程 CRUD（新增／改名以按鈕觸發／刪除；使用中禁刪 409）
- 出發日期改 Vuetify VDateInput（值仍存 YYYY-MM-DD）
- 純 UI（#1 內嵌 autocomplete、#3 滿版＋格內編輯一致、日期元件視覺）→ TODOS P2 交 claude-design

## 備註
- 已收/未收/未付與側滑收款面板、到帳日＝區塊 3（本區塊這些欄回 null 佔位）。
- 主表 API 一律回 updated_at，供日後樂觀鎖（TODOS P3）。
- UI 視覺／版面另列 TODOS P2「UI／UX 整體重新設計（claude-design）」；本區塊功能骨架版。
- 孤兒 `HomeView.vue`（主表取代後未路由）待清理，不影響功能。
