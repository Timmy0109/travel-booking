## ADDED Requirements

### Requirement: 旅行社與訂單業務窗口的維護
系統 SHALL 提供 `agencies`（旅行社）與 `agency_contacts`（訂單業務窗口＝LINE 名）的
建立、修改、刪除與查詢。`agency_contacts` MUST 隸屬單一 `agency`（`agency_id` FK）。
「訂單業務」MUST 一律指旅行社的窗口，MUST NOT 指涉內部員工。
金額不涉；所有文字欄位 MUST 為 utf8mb4（窗口 LINE 名可含 emoji）。

#### Scenario: 新增旅行社
- **WHEN** 於設定頁輸入不重複的旅行社名稱並儲存
- **THEN** 建立該旅行社，於清單即時可見

#### Scenario: 新增窗口
- **WHEN** 選定某旅行社後，於其窗口清單新增一個 LINE 名並儲存
- **THEN** 該窗口歸屬於此旅行社，於該社窗口清單可見

#### Scenario: 修改與刪除
- **WHEN** 對既有旅行社或窗口改名或刪除
- **THEN** 變更即時反映；刪除旅行社時其底下窗口一併移除

### Requirement: 完全重複防護（DB 唯一）
系統 SHALL 以資料庫唯一約束擋下完全重複：`agencies.name` MUST 唯一；
`agency_contacts` MUST 在 `(agency_id, line_name)` 複合唯一。
違反時 API MUST 回 422 並附可讀訊息，MUST NOT 建立重複列。

#### Scenario: 旅行社同名擋下
- **WHEN** 新增一個與既有旅行社完全同名的旅行社
- **THEN** API 回 422，不新增

#### Scenario: 同社同名窗口擋下
- **WHEN** 於同一旅行社新增與既有窗口完全同名的窗口
- **THEN** API 回 422，不新增；不同旅行社可有同名窗口

### Requirement: 相似名稱比對（軟提示防重複）
系統 SHALL 提供搜尋／建議端點，於使用者打字時回傳「完全相同」與「相似既有」清單，
供前端即時提示，避免建立近似重複。相似比對 SHALL 由共用服務 `SimilarityMatcher` 提供：
正規化（去前後空白、全半形統一、大小寫統一）後，依「完全相同 → 子字串包含 →
Levenshtein 距離門檻」判定。相似 MUST 僅為軟提示，MUST NOT 阻擋儲存（只有完全相同由 DB 唯一擋）。

#### Scenario: 打相似名出現防重複提示
- **WHEN** 已存在旅行社「大興旅行社」，使用者於新增框輸入「大興旅行」
- **THEN** 建議清單列出「大興旅行社」為相似項，提示可能重複

#### Scenario: 正規化後視為相同候選
- **WHEN** 已存在窗口「Amy」，使用者輸入「ａｍｙ　」（全形＋尾空白）
- **THEN** 正規化後比對，建議清單將「Amy」列為完全相同候選

#### Scenario: 相似不阻擋建檔
- **WHEN** 使用者看到相似提示後仍確認要新增
- **THEN** 系統允許建立（因非完全相同）

### Requirement: 打字自動建檔
系統 SHALL 支援「找不到相符時直接以輸入字串建檔」的流程，供區塊 2 訂單表單於填寫
旅行社／窗口時，若無既有相符者可即時建立並回傳其 id。

#### Scenario: 訂單表單即時建旅行社
- **WHEN** 填單時輸入一個尚不存在的旅行社名並選擇「直接建立」
- **THEN** 建立該旅行社並回傳 id，供訂單即刻引用

### Requirement: 業務規則附 Pest 測試
相似比對、唯一性、CRUD 與參照關係 MUST 有 Pest 測試覆蓋；未過測試不得視為驗收通過。

#### Scenario: 相似比對與唯一性測試綠
- **WHEN** 執行 `sail test`
- **THEN** 涵蓋相似比對（正規化／子字串／Levenshtein 門檻）、唯一約束、cascade 刪除的測試全數通過
