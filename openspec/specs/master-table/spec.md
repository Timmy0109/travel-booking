# master-table 規格

> 區塊 2 驗收後歸檔（2026-07-27）；源自 `changes/archive/block-2-master-table`。
> UI 視覺／版面另列 TODOS P2「UI／UX 整體重新設計（claude-design）」；本規格描述功能與行為。

## Purpose

「客人報名表」為 v2 唯一主表：所有訂單於此一張表填寫與檢視，其他視圖從它衍生。
一張大表、一頁看全、格內直接編輯；禁用展開列。

## Requirements

### Requirement: 單一主表工作流
系統 SHALL 以「客人報名表」為唯一主表：所有訂單資料於此一張表填寫與檢視，其他視圖從它衍生。
主表 MUST NOT 使用展開列（expandable row）呈現明細。畫面 SHALL 以「一張大表、一頁看全、
格內直接編輯」為中心，桌機優先且 SHALL 可在手機瀏覽器查詢與捲動。

#### Scenario: 一頁看全、格內編輯不離開主表
- **WHEN** 使用者建立一張訂單、修改某格、加額外費用、勾取消
- **THEN** 全程於主表完成，不跳離頁面；系統算的欄位與手算一致

### Requirement: 訂單資料表與客人歸戶
系統 SHALL 建立 `orders`（去正規化）、`order_extras`、`customers`、`workflow_statuses`。
填客名時 SHALL 即時以 `SimilarityMatcher` 顯示相似既有客人以防重複建檔，並提供事後合併
（`customers.merged_into_id`）。旅行社／窗口沿用區塊 1 的打字自動建檔＋相似提示。

#### Scenario: 客人自動歸戶
- **WHEN** 新增訂單時輸入與既有客人相似的姓名
- **THEN** 即時列出相似客人供選既有或確認新建（防重複）

### Requirement: 訂單編號自動產生
系統 SHALL 於新建訂單時自動產生 `order_no` = `TTR{建立年 yy}-{每年 0001 起 4 位流水}`，
以 DB 唯一約束＋撞號重試確保不重複。匯入既有訂單 SHALL 沿用其原始 order_no。

#### Scenario: 新單自動編號
- **WHEN** 於 2026 年建立當年第一張新訂單
- **THEN** order_no 為 `TTR26-0001`，後續遞增

### Requirement: 訂單狀態與作業流程
訂單狀態 SHALL 為固定選項：詢價中／收訂金中／已付訂金／請收尾款／已付尾款／退款中，
非使用者可管理清單；新建訂單狀態 SHALL 預設「詢價中」。取消為獨立旗標（`cancelled`），不在狀態內。
作業流程（`workflow_statuses`）SHALL 為可管理清單：可新增／改名／刪除，且 seed 預設六種；
刪除時若被任一訂單引用 MUST 禁止（回 409）。

#### Scenario: 狀態為固定選項
- **WHEN** 於狀態下拉選取
- **THEN** 僅提供六個固定選項（現有訂單的非標準值仍能於該格顯示）

#### Scenario: 作業流程使用中禁刪
- **WHEN** 刪除一個被訂單引用的作業流程
- **THEN** 回 409 並提示「此作業流程已被訂單使用，不可刪除」，不刪除

### Requirement: 格內編輯、凍結欄、排序、篩選、搜尋、取消
主表 SHALL 提供：全欄橫向捲動與左側基本欄凍結；欄頭排序（預設出發日期舊→新，
編輯中的列不即時跳位）；篩選（狀態／日期區間／旅行社）；全域搜尋（比對 order_no／group_code／
客戶姓名／出發日期）；彈窗新增訂單；取消訂單（`cancelled=true` → 列變灰、利潤顯示 0、可篩）。
金額類/人數格內直接編輯即存；出發日期以 Vuetify 日曆輸入（值存 `YYYY-MM-DD`）；
旅行社／窗口／客人（歸戶類）以彈窗編輯。每列 API 回應 SHALL 含 `updated_at`（供日後樂觀鎖）。

#### Scenario: 格內即存
- **WHEN** 使用者點某金額格改值並離開
- **THEN** 立即送出單欄更新並回填該列最新計算欄（失敗則回滾並提示）

#### Scenario: 取消訂單隔離
- **WHEN** 勾選某訂單取消
- **THEN** 該列變灰、利潤顯示 0，且可用篩選隔離取消單

### Requirement: 參照保護（補 basic-data）
`agencies`／`agency_contacts` 被 `orders` 引用時 MUST NOT 可刪除（回 409 並提示），
未被引用者才可刪。

#### Scenario: 有訂單的旅行社禁刪
- **WHEN** 刪除一個已被訂單引用的旅行社
- **THEN** 回 409 並提示「此旅行社已有訂單，不可刪除」，不刪除
