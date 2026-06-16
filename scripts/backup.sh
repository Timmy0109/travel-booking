#!/usr/bin/env bash
#
# 主機端資料庫備份腳本（不需容器內安裝 mysql-client）
# 直接在 mysql 容器內執行 mysqldump，輸出 gzip 壓縮檔到 ./storage/app/backups/
#
# 手動執行：  ./scripts/backup.sh
# 每日排程（主機 crontab，每天 02:00）：
#   0 2 * * * cd /Users/timoli/travel-booking && ./scripts/backup.sh >> storage/logs/backup.log 2>&1
#
set -euo pipefail

cd "$(dirname "$0")/.."

# compose.yaml 參考到 WWWUSER/WWWGROUP，補上預設值避免 cron 輸出雜訊
export WWWUSER="${WWWUSER:-$(id -u)}"
export WWWGROUP="${WWWGROUP:-$(id -g)}"

# 從 .env 讀取資料庫設定
DB_DATABASE=$(grep -E '^DB_DATABASE=' .env | cut -d '=' -f2-)
DB_PASSWORD=$(grep -E '^DB_PASSWORD=' .env | cut -d '=' -f2-)
DB_USERNAME=$(grep -E '^DB_USERNAME=' .env | cut -d '=' -f2-)

BACKUP_DIR="storage/app/backups"
mkdir -p "$BACKUP_DIR"

STAMP=$(date +%Y%m%d-%H%M%S)
OUTFILE="${BACKUP_DIR}/backup-${DB_DATABASE}-${STAMP}.sql.gz"

echo "[$(date '+%F %T')] 開始備份資料庫 ${DB_DATABASE} → ${OUTFILE}"

# --no-tablespaces：sail 使用者無 PROCESS 權限，加此旗標避免警告
docker compose exec -T mysql \
  mysqldump --user="${DB_USERNAME}" --password="${DB_PASSWORD}" \
  --single-transaction --quick --no-tablespaces --default-character-set=utf8mb4 \
  "${DB_DATABASE}" | gzip > "${OUTFILE}"

# 完整性檢查：檔案需存在、非空、且為合法 gzip
if [ ! -s "${OUTFILE}" ] || ! gzip -t "${OUTFILE}" 2>/dev/null; then
  echo "[$(date '+%F %T')] 備份失敗：產出檔不存在、為空或非合法 gzip" >&2
  rm -f "${OUTFILE}"
  exit 1
fi

echo "[$(date '+%F %T')] 備份完成：$(du -h "${OUTFILE}" | cut -f1)"

# 清除 14 天前的舊備份
find "${BACKUP_DIR}" -name 'backup-*.sql.gz' -mtime +14 -delete
echo "[$(date '+%F %T')] 已清除 14 天前的舊備份"
