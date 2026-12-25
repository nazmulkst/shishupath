#!/usr/bin/env bash
#
# Nightly encrypted off-server backup of Shishupath (docs/DEPLOY.md → 4. Backups).
# Same design as the ERP's deploy/backup.sh on this server. Run as root by /etc/cron.d/shishupath.
#   - database: pg_dump (custom format) of shishupath, run as `postgres`. It holds parents'
#     emails and phone numbers, so nothing unencrypted ever leaves the server.
#   - files: shared/storage/app (copies of audio clips, which also live in the database) and shared/.env
# Both are encrypted with `age` to the public key in AGE_RECIPIENTS_FILE (the private key is kept
# off the server; by default it is the ERP's key pair) and copied with rclone to
# RCLONE_REMOTE/daily/<date>/; Sundays also to weekly/.
# Kept: KEEP_DAILY (7) and KEEP_WEEKLY (4), so nothing is older than about 30 days. The privacy
# page (lang/bn/privacy.php) promises that deleted accounts leave the backups within about
# 30 days: change that text before keeping backups longer (KEEP_MONTHLY, 0 by default).
#
# Settings: /etc/shishupath/backup.env (root:root, 600):
#   RCLONE_REMOTE   required, e.g. b2:<the ERP's bucket>/shishupath (the site's own folder)
#   PING_URL        optional healthchecks.io-style URL: pinged on success, <url>/fail on failure
#   and optionally APP_DIR, DB_NAME, AGE_RECIPIENTS_FILE, KEEP_DAILY, KEEP_WEEKLY, KEEP_MONTHLY.

set -euo pipefail
umask 077

[[ -f /etc/shishupath/backup.env ]] && source /etc/shishupath/backup.env
APP_DIR="${APP_DIR:-/var/www/shishupath}"
DB_NAME="${DB_NAME:-shishupath}"
AGE_RECIPIENTS_FILE="${AGE_RECIPIENTS_FILE:-/etc/shishupath/backup.age.pub}"
KEEP_DAILY="${KEEP_DAILY:-7}"
KEEP_WEEKLY="${KEEP_WEEKLY:-4}"
KEEP_MONTHLY="${KEEP_MONTHLY:-0}"
PING_URL="${PING_URL:-}"

STARTED_AT="$(date -u +%Y-%m-%dT%H:%M:%SZ)"
WORK="$(mktemp -d /var/tmp/shishupath-backup.XXXXXX)"

ping_monitor() {
    [[ -n "$PING_URL" ]] && curl -fsS --max-time 10 -o /dev/null "$PING_URL$1" || true
}
fail() {
    echo "[$(date -u +%Y-%m-%dT%H:%M:%SZ)] Backup FAILED at line $1: ${BASH_COMMAND}" >&2
    rm -rf "$WORK"
    ping_monitor /fail
    exit 1
}
trap 'fail $LINENO' ERR

[[ $EUID -eq 0 ]] || { echo "Run as root (the nightly cron does)." >&2; false; }
RCLONE_REMOTE="${RCLONE_REMOTE:?Set RCLONE_REMOTE in /etc/shishupath/backup.env}"
[[ -s "$AGE_RECIPIENTS_FILE" ]] || { echo "Missing age public key: $AGE_RECIPIENTS_FILE" >&2; false; }

DAY="$(date -u +%F)"
TARGET="$RCLONE_REMOTE/daily/$DAY"

echo "[$STARTED_AT] Backing up $DB_NAME and files to $TARGET"
chmod 0700 "$WORK"
sudo -u postgres pg_dump --format=custom --compress=6 "$DB_NAME" | age -R "$AGE_RECIPIENTS_FILE" -o "$WORK/database.dump.age"
tar -C "$APP_DIR/shared" -czf - storage/app .env | age -R "$AGE_RECIPIENTS_FILE" -o "$WORK/files.tar.gz.age"
(cd "$WORK" && sha256sum database.dump.age files.tar.gz.age > SHA256SUMS)

rclone copy --no-traverse "$WORK" "$TARGET"
if [[ "$(date -u +%u)" == 7 ]]; then
    rclone copy --no-traverse "$WORK" "$RCLONE_REMOTE/weekly/$(date -u +%G-W%V)"
fi
if [[ "$(date -u +%d)" == 01 && "$KEEP_MONTHLY" -gt 0 ]]; then
    rclone copy --no-traverse "$WORK" "$RCLONE_REMOTE/monthly/$(date -u +%Y-%m)"
fi

prune() {
    local folder="$1" keep="$2" old folders
    folders="$(rclone lsf --dirs-only "$RCLONE_REMOTE/$folder" 2>/dev/null || true)"
    for old in $(printf '%s\n' "$folders" | sed 's#/$##' | grep -v '^$' | sort | head -n "-$keep"); do
        rclone purge "$RCLONE_REMOTE/$folder/$old"
    done
}
prune daily "$KEEP_DAILY"
prune weekly "$KEEP_WEEKLY"
prune monthly "$KEEP_MONTHLY"

rm -rf "$WORK"
ping_monitor ""
echo "[$(date -u +%Y-%m-%dT%H:%M:%SZ)] Backup done: $TARGET"
