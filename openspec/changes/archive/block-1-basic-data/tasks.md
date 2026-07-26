## 1. 資料表與模型

- [x] 1.1 migration `agencies`（name unique、note nullable、timestamps；utf8mb4）
- [x] 1.2 migration `agency_contacts`（agency_id FK cascade、line_name、note nullable、
      複合唯一 (agency_id, line_name)、timestamps；utf8mb4）
- [x] 1.3 Model `Agency`（hasMany contacts）、`AgencyContact`（belongsTo agency）＋factory

## 2. 相似比對服務

- [x] 2.1 `App\Services\SimilarityMatcher`：`normalize()`（trim/全半形/小寫）
- [x] 2.2 `mbLevenshtein()`（多位元組安全，碼位陣列 DP）＋ `rank/match()`（exact/substring/fuzzy、長度調整門檻、排序取前 N）
- [x] 2.3 Pest：正規化（全形＋尾空白→相同）、子字串、fuzzy 門檻邊界、中文多位元組距離正確（Unit 12 案綠）

## 3. CRUD API（/api/v1）

- [x] 3.1 `AgencyController`：index(q→exact/similar/items)、store、update、destroy(cascade)
- [x] 3.2 `AgencyContactController`：index(q，限定該社)、store、update、destroy
- [x] 3.3 Form Requests：name/line_name 必填、note nullable；完全重複由 unique 擋（422）
- [x] 3.4 路由掛 `/api/v1` 且 `auth:sanctum`
- [x] 3.5 Pest：CRUD、完全重複回 422、不同社可同名窗口、相似搜尋回傳結構、cascade 刪除（Feature 19 案綠）

## 4. 前端設定頁

- [x] 4.1 Pinia store `basicData`（agencies/contacts 讀寫、搜尋建議；沿用 lib/api）
- [x] 4.2 `views/BasicDataView.vue` 兩欄（左旅行社／右窗口）行內新增改名刪除、兩步建檔
- [x] 4.3 `components/SimilarNameHint.vue` 相似提示（可能重複警示）
- [x] 4.4 路由 `/settings/basic-data`（需登入）＋ App bar 入口
- [x] 4.5 Vitest：相似提示元件（非空顯示／空不顯示／labelKey）3 案綠

## 5. 驗收

- [x] 5.1 設定頁可新增／改名／刪除旅行社與窗口（2026-07-26 使用者實機驗收通過）
- [x] 5.2 打相似名出現防重複提示（2026-07-26 使用者實機驗收通過）
- [x] 5.3 `sail test`（Pest 43）＋ `sail npm run test`（Vitest 7）＋ `sail npm run build` 全綠；開發 DB 已 migrate
- [x] 5.4 使用者驗收後 openspec archive 歸檔（specs/basic-data 併入）
      ※ UI 視覺／版面另列 TODOS.md P2「UI／UX 整體重新設計（claude-design）」，不影響本區塊功能驗收。

## 備註（給區塊 2）
- orders 建好後補「被訂單引用禁刪」的參照保護（agencies／agency_contacts）。
- 客人歸戶（決策 1）沿用本區塊 `SimilarityMatcher`。
