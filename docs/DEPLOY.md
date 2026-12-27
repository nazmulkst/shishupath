# শিশুপাঠ (Shishupath): deployment guide

- **Server:** the Contabo VPS (Ubuntu 24.04, one public IP, clock in UTC) that already runs **LendenERP** (lendenerp.com) and **Safe International** (safecany.com).
- **Address now:** https://shishupath.lendenerp.com, the test site.
- **Address later:** https://shishupath.com. Section 8 moves the site; the old address then redirects.
- **Set up like Safe International.** Shishupath has its own Linux user, folder, database, PHP pool, Nginx site, certificate and backups. It reuses the software the ERP installed and never changes a file that belongs to another site. There is no Docker and no Coolify.

Commands are typed **on the server** unless a box says *(on your Mac)*. Never paste a password, key or `.env` value into chat or GitHub.

---

## 1. How the three sites share one server

When a browser connects, it sends the name of the site it wants. Nginx reads that name and sends the visitor to the right site, so one IP is enough. Each site has its own certificate.

| Piece | Shishupath |
|---|---|
| Address | shishupath.lendenerp.com (later shishupath.com) |
| Linux user | `shishupath` |
| App folder | `/var/www/shishupath` |
| Nginx site | `/etc/nginx/sites-available/shishupath.conf` |
| PHP-FPM 8.4 pool | `shishupath` (`/run/php/php8.4-fpm-shishupath.sock`), at most 8 workers |
| Database (PostgreSQL 18) | `shishupath`, role `shishupath` (not a superuser) |
| Queue workers, scheduler | none: the app has no background jobs |
| Cron | `/etc/cron.d/shishupath`: the nightly backup only |
| Server settings | `/etc/shishupath/` |
| Certificate | `shishupath.lendenerp.com` (standalone, like the ERP's) |
| Backups | the ERP's B2 bucket, folder `shishupath/` |
| Sudo for deploys | `/etc/sudoers.d/shishupath`: reload PHP-FPM, nothing else |

The `shishupath` user cannot read the other sites' files. Its PHP pool has its own memory limits, so a problem in one site does not take down the others.

### Folder layout on the server

```
/var/www/shishupath/
├── current -> releases/20270105-103000    ← Nginx serves current/public
├── releases/            the last 5 builds; each deploy adds one
├── repo/                git mirror of the GitHub repo (makes deploys faster)
└── shared/
    ├── .env             production settings (mode 600, never in git)
    └── storage/         logs, cached audio files, framework cache; kept across deploys
```

### Files in the repo's `deploy/` folder

| File | Installed as | What it is |
|---|---|---|
| `install.sh` | (run once, then after changes) | Sets up everything below. Safe to run again. |
| `deploy.sh` | runs from `current/deploy/` | Zero-downtime deploy, rollback, release list |
| `backup.sh` | runs from `current/deploy/` (root cron) | Nightly encrypted off-site backup |
| `restore.sh` | runs from `current/deploy/` (root) | Restore drill and recovery |
| `env.production.example` | `shared/.env` (first run only) | Production settings template |
| `nginx/shishupath.conf` (+ `shishupath-redirect.conf`) | `/etc/nginx/sites-available/shishupath.conf` | The site |
| `php-fpm/shishupath.conf` | `/etc/php/8.4/fpm/pool.d/shishupath.conf` | PHP pool |
| `cron/shishupath` | `/etc/cron.d/shishupath` | Nightly backup |
| `sudoers/shishupath` | `/etc/sudoers.d/shishupath` | Lets deploys reload PHP |
| `logrotate/shishupath` | `/etc/logrotate.d/shishupath` | Rotates the backup and PHP pool logs |

To change any server file: change it in git, deploy, then run `install.sh` again. Never edit the copies on the server by hand.

---

## 2. What is already on the server

The ERP's `provision.sh` installed everything, so Shishupath installs **no packages**. `install.sh` checks for each one and stops, naming what is missing.

| Already there | Notes |
|---|---|
| Nginx 1.24 | `install.sh` writes `listen 443 ssl http2;` for this version |
| PHP 8.4-FPM and CLI from packages.sury.org | needs pgsql, intl, mbstring, xml, curl, zip, fileinfo. **Never add `ppa:ondrej/php`.** |
| PostgreSQL 18 (PGDG), local only | **Never `apt install postgresql`**: that adds a second, older PostgreSQL |
| Node 22, Composer | for the build only |
| Certbot, age, rclone | Certbot in **standalone** mode |
| Swap, ufw (22/80/443), fail2ban, SSH keys only, security updates | nothing to add |

---

## 3. First-time setup

### Before you start

- [ ] Phase 15b (this guide and `deploy/`) is merged into `main`.
- [ ] You can SSH to the server as your admin user with `sudo`.
- [ ] You have SMTP details for email (parents can't finish signing up without email). The ERP's Brevo account can be used, with Shishupath's own sender.
- [ ] **Take a snapshot of the VPS** in the Contabo panel. If anything goes wrong, you can roll the whole server back.

### Step 1: DNS

In the DNS panel for lendenerp.com, add an **A record** `shishupath` pointing to the server's IPv4, TTL 300. Add no AAAA record. If the panel is Cloudflare, set it to **DNS only** (grey cloud). Otherwise the certificate fails, and the app sees Cloudflare's address instead of each visitor's.

*(on your Mac)*
```bash
dig +short shishupath.lendenerp.com      # must print the server's IP
```

### Step 2: Upload the deploy folder

*(on your Mac, in the project folder, on an up-to-date `main`)*
```bash
scp -r deploy YOUR-USER@SERVER-IP:/tmp/shishupath-deploy
```

### Step 3: Run the install script

```bash
sudo CERTBOT_EMAIL=you@example.com /tmp/shishupath-deploy/install.sh
```

It shows each step and stops at the first problem. Fix the problem and run it again; finished steps are skipped. What it does:

1. Checks that the packages from section 2 are there.
2. Creates the `shishupath` user and folders. It adds `www-data` to the `shishupath` group, so Nginx can read the public files but never `.env`.
3. Creates `/etc/shishupath/` and a `backup.env` for later. It copies the ERP's backup public key to `/etc/shishupath/backup.age.pub`.
4. Creates `shared/.env` from the template, with `APP_URL`, a new `APP_KEY` and `DB_PASSWORD` filled in.
5. Creates the database role and database with a random password, plus `~shishupath/.pgpass`. Then it checks that the role can sign in.
6. Installs the PHP pool and reloads PHP-FPM, only if `php-fpm8.4 -t` passes.
7. Installs the sudoers file, after `visudo` checks it.
8. Gets the certificate in standalone mode. **Nginx stops for about 10 seconds, so all three sites are offline for that time.** The script asks first.
9. Writes the Nginx site and reloads Nginx, only if `nginx -t` passes. Otherwise the old file goes back, so a mistake can never break the other sites.
10. Installs log rotation. The nightly backup waits until a release exists (step 7).

Check that the other sites still work:
```bash
curl -sI https://lendenerp.com/up | head -1                 # HTTP/2 200
curl -sI https://safecany.com | head -1                     # HTTP/2 200
curl -sI https://shishupath.lendenerp.com | head -1         # 404 until the first deploy
```

### Step 4: Production settings

```bash
sudo -iu shishupath nano /var/www/shishupath/shared/.env
```

`APP_URL`, `APP_KEY` and `DB_PASSWORD` are already filled in. Fill in:

| Setting | Value |
|---|---|
| `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD` | your SMTP details |
| `MAIL_FROM_ADDRESS` | a sender the SMTP account may use (with SPF/DKIM for its domain) |

An admin can instead set the mail server in the admin panel, under **সেটিংস → ইমেইল (SMTP)**: choose Brevo or another service, enter the SMTP login and key, save, then use **টেস্ট ইমেইল পাঠান**. A server saved there replaces the `MAIL_*` settings; leave its Server box empty to use `.env` again. The key is stored encrypted with `APP_KEY`, so keep `APP_KEY` unchanged or the key must be entered again.

Leave these as they are:

- `SEARCH_INDEXING=false`: every page tells search engines not to index the test site.
- `SESSION_SECURE_COOKIE=true` and **no** `SESSION_COOKIE` line: the sign-in cookie is then named `__Host-…`, which no other `*.lendenerp.com` site can set.
- `TRUSTED_PROXIES` empty: Nginx talks to PHP directly.
- `SMS_DRIVER` and `GOOGLE_*` empty for now (section 7).

**Never change `APP_KEY` later.** SMS codes, sessions and password-reset links depend on it.

### Step 5: GitHub access (read-only deploy key)

```bash
sudo -iu shishupath
ssh-keygen -t ed25519 -C "shishupath deploy key" -f ~/.ssh/id_ed25519 -N ""
cat ~/.ssh/id_ed25519.pub
```

On GitHub, open the repository → **Settings → Deploy keys → Add deploy key**. Paste the key, leave **Allow write access unticked**, and save. Then:

```bash
ssh -T git@github.com        # answer "yes" once; it greets the repository
exit
```

### Step 6: First deploy

```bash
sudo -iu shishupath /tmp/shishupath-deploy/deploy.sh
```

What it does, in order:

1. Locks, so two deploys can't run at once.
2. Fetches `main` into a new folder `releases/<date-time>` and links the shared `.env` and `storage/`.
3. Runs `composer install --no-dev`, then `npm ci && npm run build`, then deletes `node_modules`.
4. Saves a database snapshot (`/var/backups/shishupath/predeploy/`, the last 5), then runs the migrations.
5. Caches config, routes, views, events and Filament components.
6. Switches `current` to the new folder in one atomic step, then reloads PHP-FPM.
7. Checks `https://…/up`. If that fails, it switches straight back to the previous release.
8. Deletes all but the newest 5 releases.

If a step before the switch fails, the half-built folder is deleted and the live site doesn't change.

### Step 7: Install the nightly backup

```bash
sudo /tmp/shishupath-deploy/install.sh
```

This time it also installs `/etc/cron.d/shishupath`. From now on, run it from the live release: `sudo /var/www/shishupath/current/deploy/install.sh`. You can delete `/tmp/shishupath-deploy`.

### Step 8: Content and the first admin

```bash
sudo -iu shishupath
cd /var/www/shishupath/current

# Curriculum (2027, Class 4, the Math course and the English subject), the 11 Math chapter titles, and the
# multiplication chapter. Safe to run again: nothing a person edited is changed.
php8.4 artisan db:seed --force

# All other Math lessons, from the files in the repo. They arrive "in review":
# nothing goes live until a reviewer publishes it in /admin.
php8.4 artisan shishupath:import-lessons

# The first admin. You type the password yourself; it never appears on screen.
php8.4 artisan shishupath:create-staff
exit
```

Sign in at https://shishupath.lendenerp.com/admin. On the first sign-in it asks you to set up 2-step sign-in with an authenticator app. Add more staff from **Staff** in the admin. Editors write; reviewers publish.

Check:

- [ ] https://shishupath.lendenerp.com loads, with styles and Baghu.
- [ ] `curl -s https://shishupath.lendenerp.com/up` says the application is up.
- [ ] A lesson's headers have the security headers and **no** cookie:
  ```bash
  curl -s -D - -o /dev/null https://shishupath.lendenerp.com/class-4/math/multiplication/equal-groups \
    | grep -i -E '^HTTP|content-security|x-robots|strict-transport|set-cookie|cache-control'
  ```
  Expected: `Content-Security-Policy` with `script-src 'self'`, `X-Robots-Tag: noindex, nofollow`, `Strict-Transport-Security`, `Cache-Control: max-age=300, public`, and no `Set-Cookie`.
- [ ] On an Android phone: open a chapter, tap **অধ্যায়টি ফোনে রাখি**, switch on airplane mode, and open a lesson.
- [ ] Register as a parent with a real email address: the confirmation email arrives.
- [ ] https://lendenerp.com and https://safecany.com still work normally.

### Step 9: Backups

Section 4. Do it before any real parent signs up.

### Step 10: Monitoring

- **Uptime:** add `https://shishupath.lendenerp.com/up` to UptimeRobot (the ERP's account), every 5 minutes.
- **Backups:** create a check at healthchecks.io with a 1-day period, and put its URL in `PING_URL` in `/etc/shishupath/backup.env`. You get an email when a nightly backup fails or doesn't run.

---

## 4. Backups

Every night at 21:00 UTC (03:00 in Dhaka), `deploy/backup.sh` runs as root. It backs up:

- the database (`pg_dump`, custom format), which holds parents' emails and phone numbers and children's profiles;
- `shared/storage/app` (cached audio files) and `shared/.env`.

Both are **encrypted with age** and checksummed, then copied with **rclone** to `RCLONE_REMOTE/daily/<date>/`. Sunday's copy also goes to `weekly/`. Kept: **7 daily and 4 weekly, so nothing is older than about 30 days.** Nothing unencrypted leaves the server.

> The privacy page tells parents that a deleted account leaves the backups within about 30 days. Before keeping backups longer, change that text in `lang/bn/privacy.php`.

### Setup (once)

1. **Key.** Shishupath uses the **ERP's age key pair**: `install.sh` copied the public key. The private key is in your password manager and offline copy (ERP deployment guide → Backups). Check:
   ```bash
   cat /etc/shishupath/backup.age.pub     # one line starting with age1…, the same as /etc/erp/backup.age.pub
   ```
2. **Where.** The ERP's Backblaze B2 bucket, in a `shishupath/` folder. Look up the bucket in `/etc/erp/backup.env`, then:
   ```bash
   sudo nano /etc/shishupath/backup.env
   ```
   ```
   RCLONE_REMOTE=b2:<the ERP's bucket>/shishupath
   PING_URL=https://hc-ping.com/<your check id>
   ```
3. **Old versions.** In the B2 panel, check the bucket's **Lifecycle settings**: "Keep only the last version of the file" (or delete hidden versions after 1 day). Otherwise deleted backups stay as hidden versions, and the 30-day promise isn't kept.
4. **First run by hand,** then look:
   ```bash
   sudo /var/www/shishupath/current/deploy/backup.sh
   sudo rclone lsf -R "b2:<the ERP's bucket>/shishupath/daily"
   ```
5. Do the first restore drill (section 5) before parents sign up. That completes Phase 6: "A backup is restored successfully".

The log is `/var/log/shishupath-backup.log`.

### Snapshots before each deploy

`deploy.sh` also keeps the last 5 database snapshots taken just before each migration, in `/var/backups/shishupath/predeploy/`. They stay on the server only, for undoing a bad migration (section 6).

---

## 5. Restore

### Monthly restore drill (10 minutes)

1. Copy the age **private** key to the server as `/root/shishupath-backup.age.key`, mode 600.
2. Quick test, which removes everything afterwards:
   ```bash
   sudo /var/www/shishupath/current/deploy/restore.sh --test
   ```
   It must end with "Restore test passed". On the way it shows the number of migrations, users, chapters, lessons, published versions and child profiles. It also confirms that `shishupath` can read the tables.
3. Full check (once a quarter, and the first time): restore into the drill database and compare content reports.
   ```bash
   sudo /var/www/shishupath/current/deploy/restore.sh --into shishupath_restore
   sudo -iu shishupath bash -c 'cd /var/www/shishupath/current && php8.4 artisan shishupath:content-report > /tmp/live.txt \
     && php8.4 artisan shishupath:content-report --database=restore > /tmp/restored.txt && diff /tmp/live.txt /tmp/restored.txt && echo "Reports match"'
   sudo -u postgres dropdb shishupath_restore
   sudo rm -rf /var/tmp/shishupath-restore.*        # holds a copy of .env
   ```
   Content changed since last night's backup shows up as a difference. Check that it is only that.
4. Delete the private key: `sudo rm /root/shishupath-backup.age.key`.
5. Add a row to `docs/ops/restore-drills.md`: date, backup, result.

### Recovery (the database was lost or damaged)

```bash
cd /var/www/shishupath/current
sudo -u shishupath php8.4 artisan down --refresh=15          # visitors see "back soon"
sudo /var/www/shishupath/current/deploy/restore.sh --into shishupath_restored
```

Then:

1. Set `DB_DATABASE=shishupath_restored` in `shared/.env`.
2. Apply it: `sudo -iu shishupath bash -c 'cd /var/www/shishupath/current && php8.4 artisan optimize && sudo -n systemctl reload php8.4-fpm'`.
3. `sudo -u shishupath php8.4 artisan up` in `current`, then check the site and the admin.
4. Delete the private key and the `/var/tmp/shishupath-restore.*` folder.

Keep the old database until you are sure, then `sudo -u postgres dropdb shishupath`.

---

## 6. Deploys

### Manual deploy

1. On your Mac: the tests pass on the pull request; merge it into `main`.
2. *(on your Mac)*
   ```bash
   ssh YOUR-USER@SERVER-IP 'sudo -iu shishupath /var/www/shishupath/current/deploy/deploy.sh'
   ```

A deploy takes 2–4 minutes. Visitors keep the old version until the switch at the end. Phones that saved chapters pick up the new version on their next visit with internet.

```bash
sudo -iu shishupath /var/www/shishupath/current/deploy/deploy.sh releases    # list releases, show the live one
sudo -iu shishupath /var/www/shishupath/current/deploy/deploy.sh <tag|branch|commit>
```

If the deploy changed a file under `deploy/` other than the scripts (Nginx, PHP pool, cron, sudoers, log rotation), also run `sudo /var/www/shishupath/current/deploy/install.sh`.

### Rollback

```bash
sudo -iu shishupath /var/www/shishupath/current/deploy/deploy.sh rollback
```

This switches to the newest release **older** than the live one, in seconds. Run it again to go back further; the next deploy brings the site forward again. (A deploy whose health check failed has already switched back and deleted its release, so a rollback never lands on it.) **It does not undo database changes.** To keep that safe:

- Write migrations so the previous release still works (add columns first; remove old ones in a later deploy). Never edit a migration that is already on `main`.
- If a migration broke data, restore the snapshot taken just before that deploy:
  ```bash
  ls /var/backups/shishupath/predeploy/
  sudo -iu shishupath pg_restore -h 127.0.0.1 -U shishupath -d shishupath --clean --if-exists --no-owner \
    /var/backups/shishupath/predeploy/before-YYYYMMDD-HHMMSS.dump
  ```
  Sign-ups and progress saved after that snapshot are lost.

### Applying a `.env` change without a deploy

```bash
sudo -iu shishupath bash -c 'cd /var/www/shishupath/current && php8.4 artisan optimize && sudo -n systemctl reload php8.4-fpm'
```

### Maintenance mode

```bash
sudo -iu shishupath bash -c 'cd /var/www/shishupath/current && php8.4 artisan down --refresh=15'
sudo -iu shishupath bash -c 'cd /var/www/shishupath/current && php8.4 artisan up'
```

---

## 7. Email, Google sign-in and SMS

All keys go in `shared/.env`; apply them as in section 6. Details: `docs/ops/parent-accounts.md`.

| Service | Register this | `.env` |
|---|---|---|
| Email (SMTP) | SPF/DKIM for the sender's domain | `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` |
| Google sign-in | Authorised redirect URI: `https://shishupath.lendenerp.com/auth/google/callback` | `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` |
| Alpha SMS (sms.net.bd) | Keep a low balance and a spending alert | `SMS_DRIVER=alpha`, `ALPHA_SMS_API_KEY`; `ALPHA_SMS_SENDER_ID` only if approved |

Check SMS: open `/phone`, type your own number, and sign in with the code. If no code arrives, the log (section 9) says "A sign-in SMS could not be sent." with Alpha SMS's error number: 405 wrong key, 416 number refused, 417 no balance.

---

## 8. Moving to shishupath.com

Do this **before** the app is offered to the public: a phone's installed app belongs to one address. The server and IP stay the same. Afterwards the old address and `www.shishupath.com` send visitors to `https://shishupath.com`.

1. **DNS** at the shishupath.com registrar: `A @` and `A www` → the server's IP. Wait until `dig +short shishupath.com` and `dig +short www.shishupath.com` print it.
2. **Run the install script** with the new names. It gets one certificate for all three names (Nginx stops for about 10 seconds again) and rewrites the Nginx site:
   ```bash
   sudo CERTBOT_EMAIL=you@example.com APP_HOST=shishupath.com \
     REDIRECT_HOSTS="www.shishupath.com shishupath.lendenerp.com" \
     /var/www/shishupath/current/deploy/install.sh
   ```
   It stops before touching Nginx if a name doesn't point to the server yet.
3. **App settings** in `shared/.env`, then apply (section 6):
   ```
   APP_URL=https://shishupath.com
   SEARCH_INDEXING=true          # only when the site opens to the public
   MAIL_FROM_ADDRESS=…@shishupath.com
   ```
   The app answers only `APP_URL`'s host, so do this right after step 2.
4. **Remove the old certificate:** `sudo certbot delete --cert-name shishupath.lendenerp.com`. The new certificate covers that name.
5. **Outside services:** Google sign-in redirect URI, UptimeRobot, SPF/DKIM for mail from the new domain.
6. **Check:**
   ```bash
   curl -sI https://shishupath.lendenerp.com | grep -i location     # https://shishupath.com/
   curl -sI https://www.shishupath.com | grep -i location           # https://shishupath.com/
   curl -sI https://shishupath.com | head -1                        # 200
   ```

Parents signed in on the old address sign in once more. Chapters saved on phones under the old address must be saved again, because browsers keep them per address. A phone's browser won't follow a redirect when it checks for a new service worker, so the old address answers `/service-worker` with a last worker (in `deploy/nginx/shishupath-redirect.conf`). That worker deletes the copies saved there, removes itself and reloads the page, which then follows the redirect. Otherwise a phone that once saved a chapter could keep showing old copies on slow internet.

The launch day order, checks and rollback are in docs/LAUNCH.md.

---

## 9. Logs and monitoring

| What | Where |
|---|---|
| App errors | `/var/www/shishupath/shared/storage/logs/laravel-YYYY-MM-DD.log` (14 days, warnings and errors only, never personal data) |
| Backups | `/var/log/shishupath-backup.log` |
| Nginx | `/var/log/nginx/shishupath.access.log`, `shishupath.error.log` |
| PHP-FPM pool | `/var/log/php8.4-fpm-shishupath.error.log`, `.slow.log` (requests over 10 s) |

Quick health check:

```bash
curl -s -o /dev/null -w '%{http_code}\n' https://shishupath.lendenerp.com/up   # 200
free -h && df -h /
```

**Memory** (8 GB shared by three sites): Shishupath's pool is capped at 8 workers (~100–300 MB in use). A deploy's `npm run build` briefly needs about 1 GB. If the server swaps, lower `pm.max_children` in `deploy/php-fpm/shishupath.conf`.

---

## 10. Troubleshooting

| Problem | Likely cause | Fix |
|---|---|---|
| **502 Bad Gateway** | PHP pool not running | `sudo systemctl status php8.4-fpm`; `ls -l /run/php/php8.4-fpm-shishupath.sock`; `sudo php-fpm8.4 -t` |
| **404 for every page** | No release yet | Run the first deploy |
| **400 Bad Request for every page** | `APP_URL` is not the address in the browser | Fix `APP_URL` in `shared/.env`, apply (section 6) |
| **500 error** | App error | Read the newest file in `shared/storage/logs/` |
| **Page has no styles** | The front-end build failed | Deploy again and read the `npm` output |
| **419 Page expired** | Old cookie or stale session | Confirm `SESSION_DOMAIN=null` and no `SESSION_COOKIE` line; apply `.env` |
| **No emails** | SMTP settings | Open **সেটিংস → ইমেইল (SMTP)**: its status line says which server is used. Send a test email there; it shows the server's error. If it uses `.env`, check `MAIL_*` |
| **No SMS codes** | Driver, key or balance | Section 7 |
| **`.env` change ignored** | Config is cached | Apply it (section 6) |
| **Certificate renewal fails** | Port 80 busy, or DNS changed | `sudo certbot renew --dry-run` (stops Nginx briefly); `sudo tail /var/log/letsencrypt/letsencrypt.log` |
| **"Another deploy is already running"** | A deploy was interrupted | Check none is running (`ps aux \| grep deploy.sh`), then `rm /var/www/shishupath/.deploy.lock` |
| **Deploy fails at the database snapshot** | `.pgpass` wrong | `sudo /var/www/shishupath/current/deploy/install.sh` rewrites it from `.env` |
| **Backup failed** | rclone, key or bucket | `sudo tail /var/log/shishupath-backup.log`; run `backup.sh` by hand |
| **Every parent hits "too many tries"** | The app sees one address for everyone | A Cloudflare proxy was switched on: turn it off (DNS only) |

---

## 11. Security checklist

- [ ] `APP_ENV=production` and `APP_DEBUG=false`. `shared/.env` is mode 600, owned by `shishupath`, never in git.
- [ ] `SMS_DRIVER` is `alpha` or empty, **never** `log`.
- [ ] The database role `shishupath` is not a superuser and owns only `shishupath`.
- [ ] `sudo ufw status` lists only 22, 80 and 443. `sudo ss -ltnp | grep 5432` shows PostgreSQL on 127.0.0.1 only.
- [ ] Every staff account has 2-step sign-in. No test or shared staff accounts exist.
- [ ] Backups arrive, the healthchecks.io check is green, B2 keeps no old versions, and a restore drill passed.
- [ ] `SEARCH_INDEXING=false` until the public launch on shishupath.com.
- [ ] The headers check from step 8 passes.
- [ ] Each finding still open in `docs/security-review.md` has been looked at again before launch.

---

## Appendix: quick reference

```bash
# Deploy / rollback / list
sudo -iu shishupath /var/www/shishupath/current/deploy/deploy.sh
sudo -iu shishupath /var/www/shishupath/current/deploy/deploy.sh rollback
sudo -iu shishupath /var/www/shishupath/current/deploy/deploy.sh releases

# Server files changed in git (after deploying them)
sudo /var/www/shishupath/current/deploy/install.sh

# Artisan in production
sudo -iu shishupath bash -c 'cd /var/www/shishupath/current && php8.4 artisan about'

# Services
sudo systemctl reload php8.4-fpm
sudo nginx -t && sudo systemctl reload nginx

# Backup now / restore test
sudo /var/www/shishupath/current/deploy/backup.sh
sudo /var/www/shishupath/current/deploy/restore.sh --test
```
