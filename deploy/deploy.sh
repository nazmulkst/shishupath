#!/usr/bin/env bash
#
# Zero-downtime deploy for Shishupath.
#
# Runs ON THE SERVER as the "shishupath" user. Every deploy builds a fresh copy of
# the app in releases/<timestamp>, then switches the "current" symlink in one
# atomic step. Visitors never see a half-built site.
#
#   /var/www/shishupath/
#   ├── current -> releases/20261218-103000   (Nginx serves current/public)
#   ├── releases/                             (last KEEP_RELEASES builds)
#   ├── shared/.env                           (production settings, never in git)
#   ├── shared/storage/                       (logs, audio cache, framework cache)
#   └── repo/                                 (bare git mirror, speeds up clones)
#
# Usage (docs/DEPLOY.md → Deploys). The script runs from the live release, so a change
# to it takes effect from the deploy after the one that ships it:
#   current/deploy/deploy.sh                  deploy the default branch (main)
#   current/deploy/deploy.sh <branch|tag|sha> deploy a specific branch, tag or commit
#   current/deploy/deploy.sh rollback         switch back to the previous release
#   current/deploy/deploy.sh releases         list releases and show which one is live
# The very first deploy runs it from the uploaded deploy/ folder (DEPLOY.md, step 6).
#
set -Eeuo pipefail

# ---------------------------------------------------------------------------
# Settings (override with environment variables if needed)
# ---------------------------------------------------------------------------
APP_DIR="${APP_DIR:-/var/www/shishupath}"
REPO_URL="${REPO_URL:-git@github.com:nazmulkst/shishupath.git}"
DEFAULT_BRANCH="${DEFAULT_BRANCH:-main}"
KEEP_RELEASES="${KEEP_RELEASES:-5}"
PHP_BIN="${PHP_BIN:-/usr/bin/php8.4}"
PHP_FPM_SERVICE="${PHP_FPM_SERVICE:-php8.4-fpm}"
COMPOSER_BIN="${COMPOSER_BIN:-/usr/local/bin/composer}"
HEALTH_URL="${HEALTH_URL:-}"   # e.g. https://shishupath.lendenerp.com/up (read from APP_URL when empty)

RELEASES_DIR="$APP_DIR/releases"
SHARED_DIR="$APP_DIR/shared"
REPO_DIR="$APP_DIR/repo"
CURRENT_LINK="$APP_DIR/current"
LOCK_FILE="$APP_DIR/.deploy.lock"

# ---------------------------------------------------------------------------
# Helpers
# ---------------------------------------------------------------------------
say()  { printf '\n\033[1;34m==>\033[0m %s\n' "$*"; }
ok()   { printf '\033[1;32m  ✓\033[0m %s\n' "$*"; }
warn() { printf '\033[1;33m  !\033[0m %s\n' "$*"; }
die()  { printf '\033[1;31m  ✗ %s\033[0m\n' "$*" >&2; exit 1; }

artisan() { "$PHP_BIN" artisan "$@" --no-interaction; }

reload_php() {
    # Clears OPcache (the pool never re-checks files). Graceful: running requests, the
    # other sites' included, finish first. Allowed by /etc/sudoers.d/shishupath.
    if sudo -n /usr/bin/systemctl reload "$PHP_FPM_SERVICE" 2>/dev/null; then
        ok "Reloaded $PHP_FPM_SERVICE"
    else
        warn "Could not reload $PHP_FPM_SERVICE (check /etc/sudoers.d/shishupath). Pages may show old templates until it is reloaded."
    fi
}

# Steps that must run once the given release is live. No queue workers to restart:
# the app has no queue jobs.
after_switch() {
    reload_php
}

# Compiled Blade views live in the shared storage folder under names that are the same in
# every release, so switching back to an older release must recompile its own views first.
recompile_views() {
    (cd "$1" && artisan view:cache >/dev/null) || warn "Could not recompile views for $(basename "$1"): run  php8.4 artisan view:cache  in current/."
}

switch_to() {
    local target="$1"
    # ln + mv -T is atomic: the symlink is never missing, not even for a millisecond.
    ln -sfn "$target" "$APP_DIR/current.new"
    mv -Tf "$APP_DIR/current.new" "$CURRENT_LINK"
}

health_url() {
    if [[ -n "$HEALTH_URL" ]]; then
        echo "$HEALTH_URL"
        return
    fi
    local app_url
    app_url="$(grep -E '^APP_URL=' "$SHARED_DIR/.env" | head -1 | cut -d= -f2- | tr -d '"'"'"' ')"
    echo "${app_url%/}/up"
}

list_releases() {
    local live
    live="$(readlink -f "$CURRENT_LINK" 2>/dev/null || true)"
    say "Releases in $RELEASES_DIR"
    for dir in $(ls -1 "$RELEASES_DIR" 2>/dev/null | sort -r); do
        if [[ "$RELEASES_DIR/$dir" == "$live" ]]; then
            printf '  * %s  (live)  %s\n' "$dir" "$(cat "$RELEASES_DIR/$dir/REVISION" 2>/dev/null || true)"
        else
            printf '    %s          %s\n' "$dir" "$(cat "$RELEASES_DIR/$dir/REVISION" 2>/dev/null || true)"
        fi
    done
}

rollback() {
    local live previous
    live="$(basename "$(readlink -f "$CURRENT_LINK")")"
    # The newest release OLDER than the live one (names sort by time). Never a newer one: after a
    # rollback, the newer releases are the ones that were rolled back from.
    previous="$(ls -1 "$RELEASES_DIR" | sort | awk -v live="$live" '$0 < live' | tail -1)"
    [[ -n "$previous" ]] || die "No earlier release to roll back to."

    say "Rolling back $live -> $previous"
    warn "Database migrations are NOT reversed. If the bad release changed the database, see DEPLOY.md → Deploys → Rollback."
    recompile_views "$RELEASES_DIR/$previous"
    switch_to "$RELEASES_DIR/$previous"
    (cd "$CURRENT_LINK" && after_switch)
    ok "Live release is now $previous"
}

# ---------------------------------------------------------------------------
# Main
# ---------------------------------------------------------------------------
[[ "$(id -un)" == "shishupath" ]] || die "Run this as the shishupath user:  sudo -iu shishupath $0 $*"

exec 9>"$LOCK_FILE"
flock -n 9 || die "Another deploy is already running."

case "${1:-}" in
    rollback) rollback; exit 0 ;;
    releases) list_releases; exit 0 ;;
esac

REF="${1:-$DEFAULT_BRANCH}"
RELEASE="$(date +%Y%m%d-%H%M%S)"
RELEASE_DIR="$RELEASES_DIR/$RELEASE"

[[ -f "$SHARED_DIR/.env" ]] || die "Missing $SHARED_DIR/.env. Run deploy/install.sh first (DEPLOY.md → First-time setup)."
mkdir -p "$RELEASES_DIR"

# If anything fails before the switch, delete the half-built release. The live site is untouched.
cleanup_failed() {
    warn "Deploy failed. The live site was not changed."
    [[ -d "$RELEASE_DIR" ]] && rm -rf "$RELEASE_DIR"
}
trap cleanup_failed ERR

say "Deploying '$REF' as release $RELEASE"

# 1. Get the code -------------------------------------------------------------
if [[ ! -d "$REPO_DIR" ]]; then
    git clone --mirror --quiet "$REPO_URL" "$REPO_DIR"
fi
git -C "$REPO_DIR" remote update --prune >/dev/null
git -C "$REPO_DIR" rev-parse --verify --quiet "$REF^{commit}" >/dev/null || die "Branch or tag '$REF' not found."
mkdir -p "$RELEASE_DIR"
git -C "$REPO_DIR" archive "$REF" | tar -x -C "$RELEASE_DIR"
echo "$REF $(git -C "$REPO_DIR" rev-parse --short "$REF")" > "$RELEASE_DIR/REVISION"
ok "Code for $(cat "$RELEASE_DIR/REVISION")"

# 2. Link shared files (settings + uploads survive every deploy) ---------------
mkdir -p "$SHARED_DIR/storage"/{app/public,app/private,framework/cache/data,framework/sessions,framework/views,logs}
rm -rf "$RELEASE_DIR/storage"
ln -s "$SHARED_DIR/storage" "$RELEASE_DIR/storage"
ln -s "$SHARED_DIR/.env" "$RELEASE_DIR/.env"
ok "Linked shared .env and storage"

cd "$RELEASE_DIR"

# 3. PHP dependencies ----------------------------------------------------------
"$PHP_BIN" "$COMPOSER_BIN" install --no-dev --prefer-dist --optimize-autoloader --classmap-authoritative --no-interaction --no-progress --quiet
ok "Composer packages installed"

# 4. Front-end build (Vite) ----------------------------------------------------
npm ci --no-audit --no-fund --loglevel=error
npm run build --silent
rm -rf node_modules
ok "Front-end assets built"

# 5. Laravel housekeeping ------------------------------------------------------
artisan storage:link --force >/dev/null

# Quick database snapshot before migrating, so a bad migration can be undone (keeps 5).
if [[ -f "$HOME/.pgpass" ]] && command -v pg_dump >/dev/null; then
    SNAP_DIR="${PREDEPLOY_BACKUP_DIR:-/var/backups/shishupath/predeploy}"
    mkdir -p "$SNAP_DIR"
    db_env() { grep -E "^$1=" "$SHARED_DIR/.env" | head -1 | cut -d= -f2- | tr -d '"'; }
    DB_HOST_VAL="$(db_env DB_HOST)"; DB_PORT_VAL="$(db_env DB_PORT)"
    pg_dump -h "${DB_HOST_VAL:-127.0.0.1}" -p "${DB_PORT_VAL:-5432}" -U "$(db_env DB_USERNAME)" -d "$(db_env DB_DATABASE)" \
        --format=custom --no-owner --no-privileges -f "$SNAP_DIR/before-$RELEASE.dump"
    ls -1t "$SNAP_DIR"/before-*.dump | tail -n +6 | xargs -r rm -f
    ok "Database snapshot: $SNAP_DIR/before-$RELEASE.dump"
else
    warn "No ~/.pgpass: skipped the pre-deploy database snapshot."
fi

artisan migrate --force
artisan optimize
artisan filament:optimize
ok "Migrated and cached config, routes, views, events, icons"

# 6. Go live -------------------------------------------------------------------
trap - ERR
PREVIOUS="$(readlink -f "$CURRENT_LINK" 2>/dev/null || true)"
switch_to "$RELEASE_DIR"
after_switch
ok "Live: release $RELEASE"

# 7. Health check (auto-rollback if the new release is broken) ----------------
URL="$(health_url)"
HOST="$(echo "$URL" | sed -E 's#^https?://([^/:]+).*#\1#')"
sleep 2
# --resolve asks this server's own Nginx directly, so DNS changes cannot fool the check.
if curl -fsS --max-time 15 --resolve "$HOST:443:127.0.0.1" --resolve "$HOST:80:127.0.0.1" -o /dev/null "$URL"; then
    ok "Health check passed ($URL)"
else
    warn "Health check FAILED ($URL)"
    if [[ -n "$PREVIOUS" && -d "$PREVIOUS" ]]; then
        recompile_views "$PREVIOUS"
        switch_to "$PREVIOUS"
        (cd "$PREVIOUS" && after_switch)
        # Remove the broken release, so a later rollback can never switch to it
        rm -rf "$RELEASE_DIR"
        die "Switched back to $(basename "$PREVIOUS") and removed release $RELEASE. Check $SHARED_DIR/storage/logs/. Migrations from this release were NOT reversed."
    fi
    die "No previous release to switch back to. Check $SHARED_DIR/storage/logs/."
fi

# 8. Keep only the newest releases --------------------------------------------
cd "$RELEASES_DIR"
ls -1 | sort -r | tail -n +"$((KEEP_RELEASES + 1))" | while read -r old; do
    rm -rf "${RELEASES_DIR:?}/$old"
done
ok "Kept the newest $KEEP_RELEASES releases"

say "Deploy finished."
