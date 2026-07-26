# 區塊 1：基礎資料（agencies / agency_contacts）

## Why

主表（區塊 2）的訂單一級欄位「下單的旅行社」與「該旅行社的訂單業務窗口（LINE 名）」
必須有下拉來源與自動建檔能力。CLAUDE.md 核心原則：「訂單業務」永遠指旅行社的窗口
（agency_contacts），不是內部員工。本區塊先把這兩張基礎表、CRUD API、設定頁與
「打字自動建檔＋相似比對防重複」建好，區塊 2 才能直接引用。

## What Changes

- 建 `agencies`（旅行社）與 `agency_contacts`（各社訂單業務窗口＝LINE 名）兩張表，
  utf8mb4；`agency_contacts.agency_id` FK → agencies。
- CRUD API（`/api/v1/agencies`、`/api/v1/agencies/{id}/contacts`），含：
  - 建立／修改／刪除
  - **搜尋＋相似比對建議端點**：打字時回傳「完全相同」與「相似既有」清單供防重複
  - **打字自動建檔**：找不到相符時可直接以該字串建檔（區塊 2 訂單表單會用到）
- 共用 `SimilarityMatcher` 服務（正規化＋子字串＋Levenshtein 門檻），
  agencies／agency_contacts 先用，**區塊 2 客人歸戶（決策 1）沿用同一套**。
- 前端「基礎資料設定頁」：左側旅行社清單（可搜尋／新增／改名／刪除）、
  右側選定旅行社的窗口清單（新增／改名／刪除）；輸入相似名即時提示防重複。
- Pest（後端相似比對、唯一性、CRUD、參照保護）＋ Vitest（設定頁相似提示元件）。

## Capabilities

### New Capabilities
- `basic-data`: 基礎資料維護——旅行社與訂單業務窗口的 CRUD、打字自動建檔、
  相似名稱比對防重複、參照保護；為主表兩個下拉欄位的權威來源。

### Modified Capabilities
（無）

## 已核可的設計決策（逐項，2026-07-26 定案）

> 使用者逐項核可如下：**A 共用服務、B name＋note＋硬唯一＋軟相似、C cascade-now/defer-restrict**；
> 另定「建檔時機＝兩步（打字即時相似提示 → 按『新增』鈕才建檔，避免殘字髒資料）」。

**決策 A — 相似比對做成「共用服務」**
建 `App\Services\SimilarityMatcher`（正規化：去空白／全半形統一／大小寫；比對：完全相同 →
子字串包含 → Levenshtein 距離門檻）。agencies／agency_contacts 現在用，區塊 2 customers
歸戶（決策 1）沿用同一套，避免「後面回頭改前面」。
（替代：各實體各寫簡單 LIKE，區塊 2 再重寫——較省現在、較燒之後。）

**決策 B — 欄位與防重複強度**
- `agencies`：`name`（必填、**DB 唯一**擋完全重複）、`note`（備註，可空）、timestamps。
- `agency_contacts`：`agency_id`、`line_name`（必填）、`note`（可空）、timestamps；
  **(agency_id, line_name) 複合唯一**（同一旅行社不可有兩個同名窗口）。
- 「相似（非完全相同）」只做**軟提示**，不擋存檔——完全相同才 DB 擋。

**決策 C — 刪除／參照保護**
本區塊尚無 orders 表。策略：刪旅行社時，其底下 agency_contacts 一併刪（cascade）；
待區塊 2 orders 建好後，再對「已被訂單引用」的旅行社／窗口改為**禁止刪除（restrict）**並提示。
（本區塊先做「無訂單即可刪」，區塊 2 補參照保護。）

## Impact

- 新增：`app/Models/Agency.php`、`AgencyContact.php`；兩個 migration；
  `app/Services/SimilarityMatcher.php`；`AgencyController`、`AgencyContactController`（`/api/v1`）；
  Form Requests；前端 `views/BasicDataView.vue` ＋相似提示元件＋Pinia store ＋路由。
- 不影響既有：auth／dev-environment 規格與骨架不動。
- 無新增第三方套件（Levenshtein 用 PHP 內建 `levenshtein()`／自寫；前端純 Vuetify）。

## 不做什麼（Non-goals）

- 不建 orders/payments/customers 等其他表（各屬後續區塊）。
- 不做主表畫面（區塊 2）。
- 不做旅行社「NET 底價／合約」等進階欄位（超出目前需求，YAGNI）。
- 不做參照保護的完整實作（待 orders 存在的區塊 2）。
