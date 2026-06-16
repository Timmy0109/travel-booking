# TODOS — 旅遊報名管理系統

延後處理的工作（由 /plan-ceo-review 2026-06-15 產生）。優先序 P1>P2>P3。

## P2
- [ ] **出團名單 PDF 匯出** — 本輪只做 CSV＋列印友善頁；若需正式 PDF（含公司抬頭/版型）再加。
  - 起點：`TourRosterView` 的匯出區；可評估後端產 PDF 或前端列印轉存。
- [ ] **LINE 完整模板庫** — 本輪只做「依訂單/客戶套版產生並複製」。完整版：可自訂模板 CRUD、變數清單、預覽。
  - 起點：`frontend/src/lib/lineTemplates.js` 的字串模板 → 升級為資料表 + 管理頁。

## P3
- [ ] **全面樂觀並發鎖（D3 的 C 版）** — 本輪僅金流/明細 PATCH 做 `updated_at` 衝突檢查。若日後低風險欄位也常被多人同改，再推廣到所有 PATCH。
- [ ] **角色/權限系統** — 目前所有登入者皆可讀護照完整值（靠 access log 稽核）。日後要分權時於 PassportController/相關端點套 Policy。
- [ ] **護照 OCR** — `travelers.ocr_status` 欄位已預留；自動辨識護照圖填號碼/姓名為後續。
