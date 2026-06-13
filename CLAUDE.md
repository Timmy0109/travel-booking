# 旅遊報名管理系統（Travel Booking Admin）

旅遊銷售業者的內部管理系統：向躉售旅行社採購行程後銷售給客戶，
管理訂單、三段金流、客戶歸戶、旅客資料、出團總表與 LINE 訊息模板。
使用者為內部業務 2~6 人，繁體中文介面，無客戶端登入。

## 技術棧（不可擅自更換）
- 開發環境：Docker（Laravel Sail），本機不安裝 PHP/MySQL/Node；
  所有指令一律透過 sail 執行（sail artisan / sail npm / sail test），文件與 README 也照此寫
- 後端：PHP 8.3 + Laravel 11，REST API 置於 /api/v1，Laravel Sanctum 驗證
- 前端：Vue 3（Composition API + <script setup>）+ Vuetify 3 + Pinia + Vue Router，Vite 建置
- 資料庫：MySQL 8（Sail 容器），charset 一律 utf8mb4 / utf8mb4_unicode_ci
  （客戶別名與備註含 emoji，utf8 會炸）；金額一律 INTEGER（新台幣整數，不用 DECIMAL 浮點）
- 測試：Pest（後端必寫，業務規則 100% 覆蓋）；前端關鍵元件用 Vitest
- 程式註解與 commit message 用繁體中文；資料表與欄位名用英文 snake_case

## 資料模型（11 張表，欄位定義是規格不是建議）
- customers：id, anchor_type(enum: line_uid/phone/none, 預設 phone——目前以私人 LINE 群組經營、無 OA，
  line_user_id 欄位保留待未來導入 LINE OA), line_user_id(nullable, unique),
  phone(nullable), real_name(nullable), display_name(主要稱呼), source, tags(json), timestamps, softDeletes
- customer_aliases：id, customer_id FK, alias_name, alias_type(enum: line_nick/common/legacy)
  ※ 別名只增不改不刪；搜尋客戶必須同時比對 display_name 與所有 alias_name
- travelers：id, customer_id FK, name_cn, name_passport, birthday, passport_no(加密),
  passport_expiry, diet_needs, room_pref, seat_pref, passport_img_path(加密儲存, nullable),
  ocr_status(enum: verified/pending/manual), data_source(enum: ocr/manual/agency), softDeletes
- partners：id, name, bank_account, note（合作夥伴/分潤對象）
- suppliers：id, name, contact_name, contact_phone（承辦旅行社：雄獅、可樂、旅天下…）
- staff：id, name, phone（承辦業務，與登入 users 關聯）
- tours：id, group_code(nullable, unique when not null), supplier_id FK, destination,
  depart_date, days, tour_type(enum: group/flight/free), airline, itinerary_url
- orders：id, order_no(unique, 格式 TTR{yy}-{4位流水}), customer_id FK, tour_id FK,
  staff_id FK, partner_id FK nullable（null=直客）, status(enum: inquiry/deposit_paid/
  balance_paid/completed/cancelled), contract_signed bool, receipt_issued bool, notes, timestamps
- order_items：id, order_id FK, batch_no, pax_type(enum: adult/no_bed/infant/join，需可擴充),
  qty, price_sell, price_partner nullable, price_net, extra_fee, extra_cost, note
- order_travelers：order_id FK, traveler_id FK, item_id FK, room_no(nullable),
  room_type(enum: twin/double/triple/single/any), meal_note
- payments：id, order_id FK, direction(enum: in/out), counterparty(enum: customer/supplier/partner),
  item(enum: deposit/balance/commission/refund), method(enum: transfer/card/cash),
  channel(預設 '六千金旅行社'), amount, customer_paid_date, expected_settle_date,
  settled_date nullable, bank_fee, receipt_no(nullable, unique, 格式 R{yy}-{4位流水}，產出收據時寫入),
  status(enum: pending_settle/settled/paid_supplier)

## 業務規則（核心，違反即 bug）
1. 訂單應收總額 = Σ(item.price_sell × qty) + Σ extra_fee
2. 應付承辦旅行社 = Σ(item.price_net × qty) + Σ extra_cost（extra_cost 可為負＝收入，如向客收刷卡手續費）
3. 應付夥伴佣金 = partner_id 非空時 Σ((price_sell − price_partner) × qty)，直客為 0
4. 真利潤 = 應收 − 應付旅行社 − 應付夥伴佣金
5. 未收尾款 = 應收 − Σ payments(in, customer, 非 refund)；未付餘額 = 應付 − Σ payments(out)
6. 三段金流：客人付款給六千金（代收）→ 六千金撥款到本公司 → 本公司付 NET 給承辦旅行社。
   expected_settle_date = customer_paid_date 加 N 個「工作日」：transfer N=2、card N=3，
   遇週六日與台灣國定假日順延（建 holidays 表，提供 artisan 指令匯入年度假日）
7. 金額計算全部在後端 Model/Service 層完成並含 Pest 測試；前端只顯示不計算
8. 取消訂單：status=cancelled 後利潤計為 0，退費以 payments(refund) 紀錄
9. 護照個資：passport_no 與 passport_img 用 Laravel encrypted casts；
   列表 API 一律回傳遮罩（31******9）；完整值與圖片僅限授權角色，
   每次讀取寫入 access log（誰/何時/哪位旅客）；回團後 90 天（可設定）排程刪除護照圖檔並留刪除紀錄

## 介面慣例
- Vuetify 3、繁體中文、桌機優先但需可在手機瀏覽器操作日常查詢與收款登記
- 全域搜尋框：同時比對 order_no、group_code、客戶 display_name 與所有別名、旅客姓名、出發日期
- 建立訂單選客戶時：輸入即時顯示相似既有客戶（含別名比對），防止重複建檔
- 金額顯示加千分位；日期格式 YYYY-MM-DD

## 禁止事項
- 不要在前端計算任何金額
- 不要用浮點數存金額
- 不要在未寫測試的情況下實作業務規則 1~6
- 不要自行新增第三方套件而不說明理由
