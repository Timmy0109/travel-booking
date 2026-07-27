# order-calculator 規格

> 區塊 2 主表驗收後歸檔（2026-07-27）；源自 `changes/archive/block-2-master-table`。

## Purpose

金流計算引擎：對每筆訂單即時計算「應收客人／應付旅行社／利潤」，純後端、不落庫、
Pest 全覆蓋。已收／未收／未付依賴 payments（區塊 3）。

## Requirements

### Requirement: 金流計算引擎（應收／應付／利潤）
系統 SHALL 提供後端 `OrderCalculator`，對每筆訂單即時計算「應收客人／應付旅行社／利潤」，
計算結果 MUST NOT 落庫（由 orders＋order_extras 即時算）。金額 MUST 全為 INTEGER（新台幣整數）。
前端 MUST NOT 計算任何金額，僅顯示（加千分位）。

計算式（大人/不佔床/嬰兒三型都計）：
- 應收客人 = Σ(各型客報 × 人數) + Σ order_extras(kind=fee)
- 應付旅行社 = Σ(各型 NET × 人數) + Σ order_extras(kind=fee)
- 利潤 = Σ(各型(客報 − NET) × 人數) − Σ order_extras(kind=cost)

#### Scenario: 三型都計含嬰兒差價
- **WHEN** 訂單含大人、不佔床、嬰兒各有客報與 NET 差價
- **THEN** 應收/應付/利潤皆計入三型（嬰兒差價不得漏算）

#### Scenario: 代收代付 fee 兩邊同增、利潤不變
- **WHEN** 訂單有 order_extras `kind=fee`（如客人自費行程／簽證費）
- **THEN** 應收客人與應付旅行社各 +fee，利潤不受該 fee 影響

#### Scenario: 自吸 cost 只扣利潤
- **WHEN** 訂單有 order_extras `kind=cost`（如送網卡／印刷品贈品）
- **THEN** 應收與應付不變，利潤 −cost

#### Scenario: 取消單利潤歸零
- **WHEN** 訂單 `cancelled=true`
- **THEN** 利潤恆計為 0（不論客報/NET/extras 為何）

### Requirement: 計算欄不落庫且無分潤
系統 MUST NOT 有分潤／佣金項；計算欄（應收/應付/利潤，及日後已收/未收）MUST NOT 存於資料庫欄位。
已收／未收尾款／未付餘額依賴 payments（區塊 3），本區塊 SHALL 回 null 佔位。

#### Scenario: 業務規則有 Pest
- **WHEN** 執行 `sail test`
- **THEN** 上述所有計算式（含 fee 兩邊同增、cost 扣利潤、三型、取消歸零、大額不溢位）皆有 Pest 覆蓋且通過
