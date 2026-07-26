# 區塊 1 設計註記

## SimilarityMatcher（共用相似比對服務）

**位置**：`app/Services/SimilarityMatcher.php`（純函式、無狀態、可單測）。

**正規化 `normalize(string): string`**
1. `trim` 前後空白，內部連續空白壓成單一。
2. 全形→半形（英數與空白）：`mb_convert_kana($s, 'as')`。
3. 英文轉小寫 `mb_strtolower`。
（中文不做注音／拼音轉換——YAGNI，過度比對反而吵。）

**比對 `rank(string $q, iterable $candidates): array`**
回傳依相似度排序的候選，每筆標記 `match`：
- `exact`：正規化後字串完全相同。
- `substring`：一方包含另一方（且長度差在合理範圍）。
- `fuzzy`：Levenshtein 距離 ≤ 門檻。門檻隨長度調整：
  `threshold = max(1, floor(min(len_a, len_b) * 0.34))`（約可容一個字元誤差 / 每 3 字）。
- 以 `distance` 升冪、`match` 權重（exact>substring>fuzzy）排序，取前 N（預設 8）。

**注意**：`levenshtein()` 為位元組計算，中文 UTF-8 需先轉成「碼位陣列」比對
（自寫 `mbLevenshtein`，避免多位元組被拆成多次距離放大）。此為關鍵，須有測試。

**重用**：區塊 2 客人歸戶（決策 1）直接注入同一服務比對 `customers.name`；
本區塊即把介面設計成「傳入候選集合」而非綁死 agencies 表。

## API 形態（/api/v1）

- `GET  /agencies?q=大興` → `{ exact: [...], similar: [...], items: [...] }`
  （q 空白時回全部；有 q 時走 SimilarityMatcher）
- `POST /agencies` `{ name, note? }` → 201（完全重複回 422）
- `PUT  /agencies/{id}` `{ name?, note? }`
- `DELETE /agencies/{id}`（cascade 刪其 contacts）
- `GET  /agencies/{id}/contacts?q=Amy` → 同上結構（相似比對限定該社窗口）
- `POST /agencies/{id}/contacts` `{ line_name, note? }`
- `PUT  /agency-contacts/{id}` / `DELETE /agency-contacts/{id}`

回應皆走既有 `data` 包裝慣例（比照 auth 的 `data.*`）。

## 前端設定頁

`views/BasicDataView.vue`：兩欄版面。
- 左：旅行社搜尋框（打字即時呼叫 `GET /agencies?q=`，相似項以警示色標「可能重複」）
  ＋清單（點選載入右欄）＋行內新增／改名／刪除。
- 右：選定旅行社的窗口清單，同樣行內編輯＋相似提示。
- 路由 `/settings/basic-data`，App bar 加入口；需登入（沿用守衛）。
- 相似提示抽成 `components/SimilarNameHint.vue`，供 Vitest 單測（輸入相似字→顯示提示）。

## 刪除／參照保護（本區塊範圍）

- migration：`agency_contacts.agency_id` → `onDelete('cascade')`。
- orders 表尚不存在，故本區塊不做「被訂單引用禁刪」；於區塊 2 建 orders 時，
  以 `restrictOnDelete` 或應用層檢查補上，並在 UI 提示「此旅行社已有訂單，不可刪除」。
  （記於 tasks 收尾，作為區塊 2 的前置備註。）
