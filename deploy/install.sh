#!/usr/bin/env bash
#
# Sets up Shishupath next to LendenERP (and Safe International) on the shared server
# (docs/DEPLOY.md → 3. First-time setup). Run as root from the uploaded deploy/ folder:
#
#   sudo CERTBOT_EMAIL=you@example.com ./install.sh
#
# Optional:
#   APP_HOST=shishupath.lendenerp.com   the site's address (default shown)
#   REDIRECT_HOSTS="…"                  extra names (space-separated) that redirect to APP_HOST and are
#                                       added to its certificate. Empty by default; set when moving to
#                                       shishupath.com (DEPLOY.md → 8).
#
# It installs NO packages: the server already has everything from the ERP's provision.sh
# (Nginx, PHP 8.4, PostgreSQL 18, Certbot, Node, Composer, age, rclone). It only adds the
# site's own user, folders, database, PHP pool, Nginx site, certificate, cron, sudoers and
# log rotation, and never edits a file that belongs to another site.
# Safe to run again: every step checks what is already there. Run it once more after the
# first deploy: it then installs the nightly backup.

set -euo pipefail

APP_HOST="${APP_HOST:-shishupath.lendenerp.com}"
REDIRECT_HOSTS="${REDIRECT_HOSTS-}"
CERTBOT_EMAIL="${CERTBOT_EMAIL:-}"
APP_USER=shishupath
APP_DIR=/var/www/shishupath
DB_NAME=shishupath
DB_USER=shishupath
PHP_VERSION=8.4
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

step() { printf '\n\033[1;34m==>\033[0m %s\n' "$*"; }
note() { printf '    %s\n' "$*"; }
die()  { printf '\033[1;31m  ✗ %s\033[0m\n' "$*" >&2; exit 1; }

[[ $EUID -eq 0 ]] || die "Run as root:  sudo CERTBOT_EMAIL=you@example.com $0"
[[ "$APP_HOST $REDIRECT_HOSTS" =~ ^[A-Za-z0-9.\ -]+$ ]] || die "APP_HOST and REDIRECT_HOSTS may contain only host names."
REDIRECT_HOSTS="$(echo $REDIRECT_HOSTS)"   # one space between names
ENV_FILE="$APP_DIR/shared/.env"

# ---------------------------------------------------------------------------
step "Checking the server has what the ERP installed"
# ---------------------------------------------------------------------------
missing=()
for command in nginx "php$PHP_VERSION" "php-fpm$PHP_VERSION" psql pg_dump certbot age rclone git node npm openssl visudo; do
    command -v "$command" >/dev/null || missing+=("$command")
done
[[ -x /usr/local/bin/composer ]] || missing+=("/usr/local/bin/composer")
(( ${#missing[@]} == 0 )) || die "Not found: ${missing[*]}. This script installs no packages; see DEPLOY.md → 2."
modules="$("php$PHP_VERSION" -m)"
for module in pdo_pgsql intl mbstring xml curl zip fileinfo; do
    grep -qix "$module" <<<"$modules" || missing+=("php$PHP_VERSION-$module")
done
(( ${#missing[@]} == 0 )) || die "Missing PHP extensions: ${missing[*]}. Install them with apt (packages.sury.org), then run this again."
node_major="$(node -v | sed -E 's/^v([0-9]+).*/\1/')"
(( node_major >= 20 )) || die "Node $(node -v) is too old for the front-end build (20 or newer)."
note "Nginx $(nginx -v 2>&1 | sed 's#.*/##'), PHP $PHP_VERSION, $(psql --version | awk '{print "PostgreSQL " $3}'), Node $(node -v)."

# ---------------------------------------------------------------------------
step "Linux user $APP_USER and folders"
# ---------------------------------------------------------------------------
if ! id -u "$APP_USER" >/dev/null 2>&1; then
    adduser --system --group --shell /bin/bash --home "/home/$APP_USER" "$APP_USER"
    note "Created user $APP_USER."
fi
# Nginx (www-data) reads the public files through the shishupath group; it cannot read .env (600).
grep -qw "$APP_USER" <<<"$(id -nG www-data)" || usermod -aG "$APP_USER" www-data
install -d -m 0750 -o "$APP_USER" -g "$APP_USER" "$APP_DIR"
install -d -m 0755 -o "$APP_USER" -g "$APP_USER" "$APP_DIR/releases" "$APP_DIR/shared"
# Every level is listed: `install -d` creates missing parent folders as root.
for dir in "" app app/public app/private framework framework/cache framework/cache/data framework/sessions framework/views logs; do
    install -d -m 0755 -o "$APP_USER" -g "$APP_USER" "$APP_DIR/shared/storage${dir:+/$dir}"
done
# Database snapshots taken by deploy.sh before each migration (the last 5).
install -d -m 0700 -o "$APP_USER" -g "$APP_USER" /var/backups/shishupath /var/backups/shishupath/predeploy

# ---------------------------------------------------------------------------
step "Server settings in /etc/shishupath"
# ---------------------------------------------------------------------------
install -d -m 0750 -o root -g "$APP_USER" /etc/shishupath
if [[ ! -f /etc/shishupath/backup.env ]]; then
    cat > /etc/shishupath/backup.env <<'CONF'
# Backup settings for deploy/backup.sh (DEPLOY.md → 4. Backups). root:root, mode 600.
# Shishupath's own folder in the ERP's Backblaze B2 bucket (see the ERP's /etc/erp/backup.env):
RCLONE_REMOTE=
# Optional: healthchecks.io-style URL, pinged after each backup (and <url>/fail on failure).
PING_URL=
CONF
    note "Wrote /etc/shishupath/backup.env: set RCLONE_REMOTE in it."
fi
chown root:root /etc/shishupath/backup.env
chmod 0600 /etc/shishupath/backup.env
if [[ ! -s /etc/shishupath/backup.age.pub && -s /etc/erp/backup.age.pub ]]; then
    install -m 0644 -o root -g root /etc/erp/backup.age.pub /etc/shishupath/backup.age.pub
    note "Copied the ERP's backup public key to /etc/shishupath/backup.age.pub."
fi
[[ -s /etc/shishupath/backup.age.pub ]] || note "No /etc/shishupath/backup.age.pub yet: backups will fail until it exists (DEPLOY.md → 4)."

# ---------------------------------------------------------------------------
step "Production settings ($ENV_FILE)"
# ---------------------------------------------------------------------------
if [[ ! -f "$ENV_FILE" ]]; then
    install -m 0600 -o "$APP_USER" -g "$APP_USER" "$SCRIPT_DIR/env.production.example" "$ENV_FILE"
    sed -i "s#^APP_URL=.*#APP_URL=https://$APP_HOST#" "$ENV_FILE"
    note "Created it from env.production.example."
fi
chown "$APP_USER:$APP_USER" "$ENV_FILE"
chmod 0600 "$ENV_FILE"
env_value() { grep -E "^$1=" "$ENV_FILE" | head -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }
if [[ -z "$(env_value APP_KEY)" ]]; then
    sed -i "s#^APP_KEY=.*#APP_KEY=base64:$(openssl rand -base64 32)#" "$ENV_FILE"
    note "Generated APP_KEY."
fi
app_url_host="$(env_value APP_URL | sed -E 's#^https?://([^/:]+).*#\1#')"
[[ "$app_url_host" == "$APP_HOST" ]] || note "WARNING: APP_URL in .env is for '$app_url_host', not '$APP_HOST'. The app answers only APP_URL's host: change it by hand (DEPLOY.md → 8)."

# ---------------------------------------------------------------------------
step "PostgreSQL: role $DB_USER and database $DB_NAME"
# ---------------------------------------------------------------------------
PGPASS_FILE="/home/$APP_USER/.pgpass"
# grep reads a finished string, not a pipe: with pipefail a pipe into grep -q can fail by chance.
if ! grep -q 1 <<<"$(sudo -u postgres psql -tAc "select 1 from pg_roles where rolname = '$DB_USER'")"; then
    db_password="$(openssl rand -hex 24)"
    # Sent on stdin, so the password never shows in the process list.
    sudo -u postgres psql -q -v ON_ERROR_STOP=1 <<SQL
CREATE ROLE $DB_USER LOGIN PASSWORD '$db_password' NOSUPERUSER NOCREATEDB NOCREATEROLE NOBYPASSRLS;
SQL
    if [[ -z "$(env_value DB_PASSWORD)" ]]; then
        sed -i "s#^DB_PASSWORD=.*#DB_PASSWORD=$db_password#" "$ENV_FILE"
        note "Created role $DB_USER; its password is in .env (DB_PASSWORD)."
    else
        die "Created role $DB_USER, but .env already has a DB_PASSWORD. Set the role's password to match: sudo -u postgres psql -c '\\password $DB_USER'"
    fi
    unset db_password
fi
grep -q 1 <<<"$(sudo -u postgres psql -tAc "select 1 from pg_database where datname = '$DB_NAME'")" \
    || sudo -u postgres createdb -O "$DB_USER" -E UTF8 -T template0 "$DB_NAME"
sudo -u postgres psql -q -v ON_ERROR_STOP=1 -c "REVOKE ALL ON DATABASE $DB_NAME FROM PUBLIC" \
    -c "ALTER ROLE $DB_USER NOSUPERUSER NOBYPASSRLS"
# ~/.pgpass lets deploy.sh take a database snapshot before each migration.
db_password="$(env_value DB_PASSWORD)"
if [[ -n "$db_password" ]]; then
    install -m 0600 -o "$APP_USER" -g "$APP_USER" /dev/null "$PGPASS_FILE.new"
    # Any database name: deploys keep working after a restore into a new database.
    printf '127.0.0.1:5432:*:%s:%s\n' "$DB_USER" "$db_password" > "$PGPASS_FILE.new"
    mv -f "$PGPASS_FILE.new" "$PGPASS_FILE"
    sudo -H -u "$APP_USER" psql -h 127.0.0.1 -U "$DB_USER" -d "$DB_NAME" -tAc 'select 1' >/dev/null \
        || die "$DB_USER cannot sign in to $DB_NAME with the DB_PASSWORD in .env."
    note "$DB_USER signs in to $DB_NAME with the password in .env."
fi
unset db_password

# ---------------------------------------------------------------------------
step "PHP-FPM pool shishupath (next to the other sites' pools)"
# ---------------------------------------------------------------------------
POOL_FILE="/etc/php/$PHP_VERSION/fpm/pool.d/shishupath.conf"
[[ -f "$POOL_FILE" ]] && cp -p "$POOL_FILE" "$POOL_FILE.previous"
install -m 0644 "$SCRIPT_DIR/php-fpm/shishupath.conf" "$POOL_FILE"
if ! "php-fpm$PHP_VERSION" -t 2>/dev/null; then
    if [[ -f "$POOL_FILE.previous" ]]; then mv -f "$POOL_FILE.previous" "$POOL_FILE"; else rm -f "$POOL_FILE"; fi
    "php-fpm$PHP_VERSION" -t || true
    die "The PHP-FPM configuration test failed; the previous pool file is back and PHP-FPM was not reloaded."
fi
rm -f "$POOL_FILE.previous"
# Reload is graceful: the other sites' running requests finish first.
systemctl reload "php$PHP_VERSION-fpm"
for _ in 1 2 3 4 5; do [[ -S /run/php/php$PHP_VERSION-fpm-shishupath.sock ]] && break; sleep 1; done
[[ -S /run/php/php$PHP_VERSION-fpm-shishupath.sock ]] || die "PHP-FPM did not create /run/php/php$PHP_VERSION-fpm-shishupath.sock."
note "Socket /run/php/php$PHP_VERSION-fpm-shishupath.sock is up."

# ---------------------------------------------------------------------------
step "sudo for deploys (reload PHP-FPM only)"
# ---------------------------------------------------------------------------
visudo -cf "$SCRIPT_DIR/sudoers/shishupath" >/dev/null || die "deploy/sudoers/shishupath has a syntax error."
install -m 0440 -o root -g root "$SCRIPT_DIR/sudoers/shishupath" /etc/sudoers.d/shishupath

# ---------------------------------------------------------------------------
step "Certificate for $APP_HOST${REDIRECT_HOSTS:+ $REDIRECT_HOSTS}"
# ---------------------------------------------------------------------------
certificate="/etc/letsencrypt/live/$APP_HOST/cert.pem"
certificate_names=""
[[ -f "$certificate" ]] && certificate_names="$(openssl x509 -in "$certificate" -noout -ext subjectAltName | tr ', ' '\n\n')"
domains=()
needs_certificate=false
server_addresses=" $(hostname -I) "
for host in $APP_HOST $REDIRECT_HOSTS; do
    domains+=(-d "$host")
    grep -qx "DNS:$host" <<<"$certificate_names" && continue
    needs_certificate=true
    # getent exits 2 for an unknown name; without `|| true`, set -e would end the script here
    # silently, before the message below could explain it.
    address="$(getent ahostsv4 "$host" | awk 'NR == 1 { print $1 }' || true)"
    [[ -n "$address" ]] || die "$host does not resolve yet. Add its DNS A record (DEPLOY.md, step 1) and wait."
    [[ "$server_addresses" == *" $address "* ]] || die "$host points to $address, not to this server ($(hostname -I | xargs)). Fix its DNS A record first (and turn off any Cloudflare proxy for it)."
done
if [[ "$needs_certificate" == true ]]; then
    [[ -n "$CERTBOT_EMAIL" ]] || die "Set CERTBOT_EMAIL for certificate expiry notices:  sudo CERTBOT_EMAIL=you@example.com $0"
    # Standalone mode, as the ERP's certificates use: the ERP's renewal hooks stop Nginx for
    # every renewal, so a webroot certificate could never renew on this server.
    echo "    Getting the certificate stops Nginx for about 10 seconds: every site on this server is offline for that time."
    if [[ -t 0 ]]; then
        read -r -p "    Continue? [y/N] " answer
        [[ "$answer" =~ ^[Yy]$ ]] || die "Stopped before getting the certificate. Nothing about Nginx was changed."
    fi
    certbot certonly --standalone --non-interactive --agree-tos --no-eff-email -m "$CERTBOT_EMAIL" \
        --cert-name "$APP_HOST" --expand "${domains[@]}" \
        --pre-hook "systemctl stop nginx" --post-hook "systemctl start nginx"
    note "Certificate saved; renewals stop and start Nginx the same way (stored in /etc/letsencrypt/renewal/$APP_HOST.conf)."
else
    note "The existing certificate already covers every name."
fi

# ---------------------------------------------------------------------------
step "Nginx site"
# ---------------------------------------------------------------------------
SITE_FILE=/etc/nginx/sites-available/shishupath.conf
SITE_LINK=/etc/nginx/sites-enabled/shishupath.conf
rendered="$(mktemp)"
sed -e "s/{{APP_HOST}}/$APP_HOST/g" -e "s/{{REDIRECT_HOSTS}}/${REDIRECT_HOSTS:+ $REDIRECT_HOSTS}/g" -e "s#{{APP_DIR}}#$APP_DIR#g" \
    "$SCRIPT_DIR/nginx/shishupath.conf" > "$rendered"
if [[ -n "$REDIRECT_HOSTS" ]]; then
    sed -e "s/{{APP_HOST}}/$APP_HOST/g" -e "s/{{REDIRECT_HOSTS}}/$REDIRECT_HOSTS/g" \
        "$SCRIPT_DIR/nginx/shishupath-redirect.conf" >> "$rendered"
fi
# The template uses `http2 on;` (Nginx 1.25.1+). Ubuntu 24.04's Nginx 1.24 only knows `listen … http2`.
nginx_version="$(nginx -v 2>&1 | sed -n 's#^nginx version: nginx/\([0-9.]*\).*#\1#p')"
if dpkg --compare-versions "$nginx_version" lt 1.25.1; then
    sed -i -e '/^[[:space:]]*http2 on;[[:space:]]*$/d' -e 's/^\([[:space:]]*listen .*443 ssl\);/\1 http2;/' "$rendered"
fi
had_site=false
[[ -f "$SITE_FILE" ]] && { cp -p "$SITE_FILE" "$SITE_FILE.previous"; had_site=true; }
install -m 0644 "$rendered" "$SITE_FILE"
rm -f "$rendered"
ln -sfn "$SITE_FILE" "$SITE_LINK"
if ! nginx -t 2>/dev/null; then
    # Never leave a broken file enabled: the other sites' next reload or renewal would fail too.
    if [[ "$had_site" == true ]]; then mv -f "$SITE_FILE.previous" "$SITE_FILE"; else rm -f "$SITE_LINK" "$SITE_FILE"; fi
    nginx -t || true
    die "The Nginx configuration test failed; the previous site file is back and Nginx was not reloaded."
fi
rm -f "$SITE_FILE.previous"
systemctl reload nginx
note "Serving https://$APP_HOST${REDIRECT_HOSTS:+ (redirecting $REDIRECT_HOSTS)}."

# ---------------------------------------------------------------------------
step "Log rotation"
# ---------------------------------------------------------------------------
install -m 0644 "$SCRIPT_DIR/logrotate/shishupath" /etc/logrotate.d/shishupath
touch /var/log/shishupath-backup.log
chmod 0640 /var/log/shishupath-backup.log

# ---------------------------------------------------------------------------
step "Nightly backup (cron)"
# ---------------------------------------------------------------------------
# The app has no queue jobs and no scheduled tasks, so there are no workers and no
# scheduler: cron only runs the backup, from the live release.
if [[ -L "$APP_DIR/current" ]]; then
    sed -e "s#{{APP_DIR}}#$APP_DIR#g" "$SCRIPT_DIR/cron/shishupath" > /etc/cron.d/shishupath
    chown root:root /etc/cron.d/shishupath
    chmod 0644 /etc/cron.d/shishupath
    note "Nightly backup: /etc/cron.d/shishupath."
else
    note "No release yet: run this script again after the first deploy to install it."
fi

step "Done"
if [[ ! -L "$APP_DIR/current" ]]; then
    cat <<NEXT
Next (docs/DEPLOY.md → 3. First-time setup):
  4. Fill the blanks in $ENV_FILE (MAIL_*; SMS and Google can wait).
  5. GitHub deploy key for $APP_USER (read-only), then:  sudo -iu $APP_USER ssh -T git@github.com
  6. First deploy:  sudo -iu $APP_USER $SCRIPT_DIR/deploy.sh
  7. Run this script again (installs the nightly backup).
NEXT
fi
