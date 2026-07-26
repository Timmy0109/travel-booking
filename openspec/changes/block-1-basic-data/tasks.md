## 1. 資料表與模型

- [ ] 1.1 migration `agencies`（name unique、note nullable、timestamps；utf8mb4）
- [ ] 1.2 migration `agency_contacts`（agency_id FK cascade、line_name、note nullable、
      複合唯一 (agency_id, line_name)、timestamps；utf8mb4）
- [ ] 1.3 Model `Agency`（hasMany contacts）、`AgencyContact`（belongsTo agency）＋factory

## 2. 相似比對服務

- [ ] 2.1 `App\Services\SimilarityMatcher`：`normalize()`（trim/全半形/小寫）
- [ ] 2.2 `mbLevenshtein()`（多位元組安全）＋ `rank()`（exact/substring/fuzzy、長度調整門檻、排序取前 N）
- [ ] 2.3 Pest：正規化（全形＋尾空白→相同）、子字串、fuzzy 門檻邊界、中文多位元組距離正確

## 3. CRUD API（/api/v1）

- [ ] 3.1 `AgencyController`：index(q→exact/similar/items)、store、update、destroy(cascade)
- [ ] 3.2 `AgencyContactController`：index(q，限定該社)、store、update、destroy
- [ ] 3.3 Form Requests：name/line_name 必填、note nullable；完全重複由 unique 擋（422）
- [ ] 3.4 路由掛 `/api/v1` 且 `auth:sanctum`
- [ ] 3.5 Pest：CRUD、完全重複回 422、不同社可同名窗口、相似搜尋回傳結構、cascade 刪除

## 4. 前端設定頁

- [ ] 4.1 Pinia store `basicData`（agencies/contacts 讀寫、搜尋建議）
- [ ] 4.2 `views/BasicDataView.vue` 兩欄（左旅行社／右窗口）行內新增改名刪除
- [ ] 4.3 `components/SimilarNameHint.vue` 相似提示（可能重複警示）
- [ ] 4.4 路由 `/settings/basic-data`（需登入）＋ App bar 入口
- [ ] 4.5 Vitest：輸入相似名→顯示防重複提示；送出新增呼叫 store

## 5. 驗收

- [ ] 5.1 設定頁可新增／改名／刪除旅行社與窗口（實機）
- [ ] 5.2 打相似名出現防重複提示（實機）
- [ ] 5.3 `sail test`（Pest）＋ `sail npm run test`（Vitest）＋ `sail npm run build` 全綠
- [ ] 5.4 使用者驗收後 openspec archive 歸檔（specs/basic-data 併入）

## 備註（給區塊 2）
- orders 建好後補「被訂單引用禁刪」的參照保護（agencies／agency_contacts）。
- 客人歸戶（決策 1）沿用本區塊 `SimilarityMatcher`。
