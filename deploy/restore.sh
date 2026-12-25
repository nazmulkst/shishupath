#!/usr/bin/env bash
#
# Restore a backup made by deploy/backup.sh (docs/DEPLOY.md → 5. Restore). Run as root on the server.
#   restore.sh --test [<backup path>]               monthly drill: restore into a scratch database, check it, drop it
#   restore.sh --into <database> [<backup path>]    restore into a NEW database owned by shishupath (for recovery)
# <backup path> defaults to the newest RCLONE_REMOTE/daily/<date>. Needs the age PRIVATE key in
# AGE_IDENTITY_FILE (default /root/shishupath-backup.age.key): bring it to the server only for the
# restore, then delete it. Files (storage/app and .env) are unpacked under /var/tmp, never over the
# live site: copy them across by hand when recovering.

set -euo pipefail

[[ -f /etc/shishupath/backup.env ]] && source /etc/shishupath/backup.env
DB_USER="${DB_USER:-shishupath}"
AGE_IDENTITY_FILE="${AGE_IDENTITY_FILE:-/root/shishupath-backup.age.key}"
RCLONE_REMOTE="${RCLONE_REMOTE:?Set RCLONE_REMOTE in /etc/shishupath/backup.env}"

[[ $EUID -eq 0 ]] || { echo "Run as root (sudo)." >&2; exit 1; }

MODE="${1:-}"
case "$MODE" in
    --test) TARGET_DB="shishupath_restore_test_$(date -u +%Y%m%d%H%M%S)"; shift ;;
    --into) TARGET_DB="${2:?Name the new database}"; shift 2 ;;
    *) echo "Usage: $0 --test [<backup path>] | --into <database> [<backup path>]" >&2; exit 2 ;;
esac

[[ "$TARGET_DB" =~ ^[a-z_][a-z0-9_]*$ ]] || { echo "Use a database name of lower-case letters, digits and _ only." >&2; exit 1; }
[[ -s "$AGE_IDENTITY_FILE" ]] || { echo "Missing the age private key: $AGE_IDENTITY_FILE" >&2; exit 1; }
if grep -q 1 <<<"$(sudo -u postgres psql -tAc "select 1 from pg_database where datname = '$TARGET_DB'")"; then
    echo "Database $TARGET_DB already exists: choose a new name." >&2
    exit 1
fi

SOURCE="${1:-}"
if [[ -z "$SOURCE" ]]; then
    latest="$(rclone lsf --dirs-only "$RCLONE_REMOTE/daily" | sed 's#/$##' | sort | tail -n 1)"
    [[ -n "$latest" ]] || { echo "No backup found in $RCLONE_REMOTE/daily" >&2; exit 1; }
    SOURCE="$RCLONE_REMOTE/daily/$latest"
fi

WORK="$(mktemp -d /var/tmp/shishupath-restore.XXXXXX)"
chmod 0700 "$WORK"
cleanup() {
    rm -f "$WORK/database.dump"
    if [[ "$MODE" == "--test" ]]; then
        sudo -u postgres dropdb --if-exists "$TARGET_DB" || true
        rm -rf "$WORK"
    fi
}
trap cleanup EXIT

echo "==> Downloading $SOURCE"
rclone copy "$SOURCE" "$WORK"
(cd "$WORK" && sha256sum -c SHA256SUMS)

echo "==> Decrypting"
age -d -i "$AGE_IDENTITY_FILE" -o "$WORK/database.dump" "$WORK/database.dump.age"
chmod 0600 "$WORK/database.dump"
mkdir -p "$WORK/files"
age -d -i "$AGE_IDENTITY_FILE" "$WORK/files.tar.gz.age" | tar -xz -C "$WORK/files"

echo "==> Restoring into $TARGET_DB"
sudo -u postgres createdb --encoding=UTF8 --template=template0 "$TARGET_DB"
# $WORK is root-only (0700), so `postgres` cannot open the dump by path: root feeds it on stdin.
sudo -u postgres pg_restore --no-owner --no-acl --exit-on-error -d "$TARGET_DB" < "$WORK/database.dump"

echo "==> Giving every object to $DB_USER"
sudo -u postgres psql -v ON_ERROR_STOP=1 -q -d "$TARGET_DB" <<SQL
ALTER DATABASE "$TARGET_DB" OWNER TO $DB_USER;
REVOKE ALL ON DATABASE "$TARGET_DB" FROM PUBLIC;
ALTER SCHEMA public OWNER TO $DB_USER;
DO \$\$
DECLARE item record;
BEGIN
    FOR item IN SELECT format('ALTER TABLE %I.%I OWNER TO $DB_USER', schemaname, tablename) AS sql FROM pg_tables WHERE schemaname = 'public' LOOP EXECUTE item.sql; END LOOP;
    FOR item IN SELECT format('ALTER SEQUENCE %I.%I OWNER TO $DB_USER', sequence_schema, sequence_name) AS sql FROM information_schema.sequences WHERE sequence_schema = 'public' LOOP EXECUTE item.sql; END LOOP;
    FOR item IN SELECT format('ALTER VIEW %I.%I OWNER TO $DB_USER', schemaname, viewname) AS sql FROM pg_views WHERE schemaname = 'public' LOOP EXECUTE item.sql; END LOOP;
    FOR item IN SELECT format('ALTER FUNCTION %s OWNER TO $DB_USER', p.oid::regprocedure) AS sql FROM pg_proc p JOIN pg_namespace n ON n.oid = p.pronamespace WHERE n.nspname = 'public' LOOP EXECUTE item.sql; END LOOP;
END
\$\$;
SQL

echo "==> Checking"
count() { sudo -u postgres psql -qtA -v ON_ERROR_STOP=1 -d "$TARGET_DB" -c "select count(*) from $1"; }
migrations="$(count migrations)"
[[ "$migrations" =~ ^[1-9][0-9]*$ ]] || { echo "The restored database has no migrations rows." >&2; exit 1; }
echo "    Migrations: $migrations, users: $(count users), chapters: $(count chapters), lessons: $(count lessons), published versions: $(count lesson_versions), child profiles: $(count child_profiles)"
# The app connects as $DB_USER: prove it can read the restored tables.
as_app="$(sudo -u postgres psql -qtA -v ON_ERROR_STOP=1 -d "$TARGET_DB" -c "set role $DB_USER; select count(*) from migrations")"
[[ "$as_app" == "$migrations" ]] || { echo "As $DB_USER the migrations table shows '$as_app' rows, not $migrations." >&2; exit 1; }
echo "    $DB_USER can read the restored tables."
[[ -s "$WORK/files/.env" ]] || { echo "The files archive has no .env." >&2; exit 1; }
echo "    Files: $(find "$WORK/files/storage/app" -type f 2>/dev/null | wc -l) restored, plus .env"

if [[ "$MODE" == "--test" ]]; then
    echo "==> Restore test passed ($SOURCE). The scratch database and files are removed."
else
    echo "==> Restored into $TARGET_DB. Files (and the old .env) are in $WORK/files: copy what you need,"
    echo "    then delete that folder. Next steps: DEPLOY.md → Restore."
fi
