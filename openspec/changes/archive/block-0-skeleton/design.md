# 區塊 0 設計：專案骨架

## Context

main 分支已 reset 到初始 commit，只剩 CLAUDE.md 與 docs 素材；v1 完整封存於 legacy-v1 分支。
本區塊要建出後續所有區塊共用的地基：Docker 開發環境、Laravel 11 後端、Vue 3 前端骨架、登入。
限制：本機不安裝 PHP/MySQL/Node；金額規則等業務邏輯不在本區塊。

## Goals / Non-Goals

**Goals:**
- `sail up` 一次啟動完整環境（PHP 8.3 + MySQL 8 + Node 同容器）
- 瀏覽器可登入並進到空白主頁（Sanctum session）
- `sail test`、`sail npm run dev/build` 皆可用
- CLAUDE.md／README 反映 v2 現實

**Non-Goals:**
- 任何業務資料表與畫面（區塊 1 起）
- 註冊頁、帳號管理 UI、角色權限
- 部署／正式環境設定

## Decisions

1. **單容器模型（沿用 legacy-v1）**：Node/Vite 與 Laravel 同在 Sail `laravel.test` 容器，
   compose 發佈 5173 埠、Vite `host 0.0.0.0`、`/api` 與 `/sanctum` proxy 到同容器 :80。
   替代方案「獨立 node 服務」被否決：多一個服務無實益，且 CLAUDE.md 明定 `sail npm` 慣例。
2. **Sanctum SPA session 驗證**（非 token）：內部系統、同網域 SPA，session + CSRF 最單純；
   「記住我」讓單人使用者幾乎不用重登。
3. **帳號用 artisan 建**（`users:create {name} {email} {--password=}`）＋ seeder 建初始帳號：
   使用者只有一人，做管理 UI 是浪費；此決策承襲 v1 審查結論。
4. **前端獨立 `frontend/` 目錄**：與 Laravel 預設 resources/ 分離，根 package.json 委派
   `sail npm run dev/build/test` 到 frontend/，避免 v1 發現的「根層死骨架」混淆。
5. **CLAUDE.md 改寫時機＝本區塊**：v1 的 11 表 schema 從 CLAUDE.md 移除，
   改為「資料模型以 openspec/specs 為準」，避免兩處規格打架。

## Risks / Trade-offs

- [單容器把 Node 綁進 PHP 容器，映像較大] → 開發機可接受；部署議題日後另議
- [Sanctum stateful 網域設定錯會出現 curl 測試 500（v1 踩過）] → `.env` 的
  SANCTUM_STATEFUL_DOMAINS 含 localhost:5173，並在 README 記明「用瀏覽器走 :5173 測，不用 curl :80」
- [CLAUDE.md 改寫後，legacy-v1 參考程式與新慣例不一致] → 搬用時逐檔改寫，不整檔複製

## Migration Plan

全新骨架無遷移。回滾＝刪除工作目錄新檔案即可（git 未合併前不影響 main）。

## Open Questions

（無——技術棧與慣例已在功能規劃報告定案）
