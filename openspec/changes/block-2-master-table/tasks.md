## 階段一：資料層＋金流引擎（先鎖對，Pest 綠才做 UI）

### 1. 資料表與模型
- [ ] 1.1 migration `customers`（name、merged_into_id self FK nullable、note、timestamps）
- [ ] 1.2 migration `workflow_statuses`（name unique、sort、timestamps）＋Seeder 預設六種
- [ ] 1.3 migration `orders`（去正規化欄位見 design；order_no unique、FK nullable、索引）
- [ ] 1.4 migration `order_extras`（order_id cascade、kind enum、name、amount、timestamps）
- [ ] 1.5 Models＋factory：Order（extras/agency/contact/customer/workflowStatus 關聯）、
      OrderExtra、Customer（自參照 mergedInto）、WorkflowStatus

### 2. OrderCalculator（決策 9~11）
- [ ] 2.1 `app/Services/OrderCalculator.php`：receivable／payable／profit（fee 兩邊同增、cost 扣利潤、
      三型都計、取消單利潤 0）；回傳計算欄陣列（已收/未收/未付先回 null 佔位）
- [ ] 2.2 Pest：三型都計、嬰兒差價、fee 兩邊同增利潤不變、cost 扣利潤、取消=0、空 extras、大額不溢位

### 3. order_no 自動編號
- [ ] 3.1 產號服務：TTR{建立年 yy}-{每年 0001 起流水}；DB 唯一＋撞號重試
- [ ] 3.2 Pest：同年遞增、跨年重置、併發不撞號（唯一約束擋）

### 4. 主表 API（/api/v1，auth:sanctum）
- [ ] 4.1 orders：index（篩選/排序/搜尋＋每列計算欄＋updated_at）、store（彈窗新增＋歸戶）、
      patch（單欄更新）、cancel、destroy
- [ ] 4.2 order_extras CRUD；customers 歸戶建議（重用 SimilarityMatcher）＋store；workflow-statuses 讀取/自增
- [ ] 4.3 Form Requests＋驗證（金額整數、必填、FK 存在）
- [ ] 4.4 Pest：建單→計算欄正確、格內 patch、取消歸零、篩選/搜尋、歸戶相似建議、workflow 自增

### 5. basic-data 參照保護（補區塊 1 遺留）
- [ ] 5.1 agencies/agency_contacts destroy：被 orders 引用→409＋訊息；未引用才可刪
- [ ] 5.2 Pest：有訂單禁刪、無訂單可刪

## 階段二：主表前端（Approach A）

### 6. 主表骨架與資料
- [ ] 6.1 Pinia store `orders`（清單/篩選/排序/搜尋、單欄 patch 樂觀更新、新增、取消、extras）
- [ ] 6.2 `views/MasterTableView.vue`：v-data-table 全欄橫捲＋左凍結（sticky CSS 自建）＋欄頭排序
- [ ] 6.3 設為預設首頁；App bar 入口

### 7. 格內編輯與歸戶
- [ ] 7.1 `EditableCell`：金額/人數/日期/文字格內即存（樂觀更新＋失敗回滾＋snackbar）
- [ ] 7.2 歸戶類欄彈窗（旅行社/窗口/客人：打字相似提示→選既有/新建，重用區塊1 元件）
- [ ] 7.3 額外費/成本明細小面板（名目＋金額，增刪回填加總）
- [ ] 7.4 狀態/流程格內下拉；取消訂單（列變灰、利潤 0、可篩）

### 8. 篩選/搜尋/新增彈窗
- [ ] 8.1 篩選列（狀態多選/日期區間/旅行社）＋全域搜尋（order_no/group_code/客名/出發日）
- [ ] 8.2 新增訂單彈窗（客人歸戶＋旅行社/窗口自動建檔＋人數/客報/NET；後端編號）
- [ ] 8.3 Vitest：EditableCell 即存呼叫 patch、歸戶彈窗、取消列樣式、計算欄顯示（千分位）

## 9. 驗收
- [ ] 9.1 `sail test`（Pest：金流 100% 覆蓋）＋ Vitest ＋ build 全綠
- [ ] 9.2 實機：建一張單→改格子→加額外費→勾取消，全程不離開主表；計算欄與手算一致
- [ ] 9.3 手機瀏覽器可查詢/捲動
- [ ] 9.4 使用者驗收後 openspec archive 歸檔（order-calculator／master-table 併入 specs/）

## 備註
- 已收/未收/未付與側滑收款面板、到帳日＝區塊 3（本區塊 API 這些欄回 null 佔位）。
- 主表 API 一律回 updated_at，供日後樂觀鎖（TODOS P3）不必改資料流。
