# Phase 6 runbook: test site on Coolify, with backups

You run each step and paste the output back. Claude checks it before you go
on to the next one.

**Never paste secrets back:** no passwords, `APP_KEY` or bucket keys. Where a
command prints one, the step says so.

Placeholders:

| Placeholder | Meaning |
|---|---|
| `<SERVER_IP>` | the Contabo server's public IP |
| `<TEST_DOMAIN>` | the test site's domain, e.g. a subdomain you own |
| `<PORT>` | a free local port for the app, chosen in step 0 (e.g. 8090) |
| `<APP_UUID>` / `<DB_UUID>` | the ids Coolify shows for the app and the database |

Rules for the whole runbook:
- Nginx stays in front on ports 80 and 443.
- The Coolify proxy stays off.
- Nothing else on the server is changed.
- If any output looks different from "expected", stop and paste it.

---

## Step 0: look around (read-only)

On the server:

```sh
free -h
df -h /
docker ps --format '{{.Names}}\t{{.Ports}}'
ss -tlnp | grep -E ':(80|443|8000|6001|6002|8090) '
cat /data/coolify/source/.env | grep -E '^(APP_PORT|SOKETI_PORT)=' || true
docker inspect coolify --format '{{.Config.Image}}'
```

From **your own computer** (not the server):

```sh
curl -m 5 -s -o /dev/null -w '%{http_code}\n' http://<SERVER_IP>:8000 || echo "not reachable"
```

**Expected:**
- At least 2 GB of memory free, and 10 GB of disk free.
- Nginx is on 80 and 443. No Coolify proxy (`coolify-proxy`) holds them.
- The curl from your computer says `not reachable`, which means the Coolify
  dashboard isn't public.
- If it prints a number, stop here. Claude will write the fix for your setup
  before anything else happens.

**Paste back:** all the output. Also say which free port to use as `<PORT>`.
8090 is suggested if nothing listens on it.

## Step 1: Contabo snapshot

In the Contabo panel, open the server, choose **Snapshots**, then **Create
snapshot**. Name it `before-shishupath-phase-6`.

**Expected:** the snapshot shows as finished.
**Paste back:** "snapshot done" and its date.
Nothing else happens until this is done.

## Step 2: Coolify settings

In the Coolify dashboard, which you reach the way step 0 showed (for example
an SSH tunnel, `ssh -L 8000:localhost:8000 root@<SERVER_IP>`):

1. **Servers → localhost → Proxy:** the proxy is stopped, and the type is
   None (Custom). Don't start it.
2. **Servers → localhost → Advanced** (or **Settings**): set **Concurrent
   builds** to 1. If there is a build timeout or build memory setting, leave
   the timeout at its default and paste what you see.

**Paste back:** a screenshot or the values of these two screens.

## Step 3: the database

In **Projects**, create a project `shishupath` (environment `test`). Then:
**+ New → Database → PostgreSQL**.

- **Image:** `postgres:18`
- **Initial database:** `shishupath`. **User:** `shishupath`. **Password:**
  keep the generated one. It is stored only in Coolify.
- **Make it publicly available:** off. There is no public port.
- **Resource limits** (Advanced): memory `512m`.
- Start it.

**Expected:** the status is Running (healthy).

**Paste back:**
- the database's UUID (`<DB_UUID>`)
- its internal host name from the "Postgres URL (internal)" line, **with the
  password removed**
- the output of:

  ```sh
  docker ps --format '{{.Names}}\t{{.Ports}}' | grep <DB_UUID>
  ```

  The Ports column must be empty.

## Step 4: the app

In the same project: **+ New → Public repository**.

- **Repository:** the Shishupath GitHub URL. **Branch:** `main`.
- **Build pack:** Dockerfile.
- **Domains:** leave empty. Host Nginx handles the domain, not Coolify.
- **Ports exposes:** `8080`.
- **Ports mappings:** `127.0.0.1:<PORT>:8080`. The `127.0.0.1:` part matters:
  it keeps the app off the internet.
- **Health check:** enabled, path `/up`, port `8080`.
- **Resource limits:** memory `512m`.

**Environment variables.** Don't tick "Build variable" on any of them.

```
APP_NAME=শিশুপাঠ
APP_ENV=production
APP_DEBUG=false
APP_KEY=<generate, see below>
APP_URL=https://<TEST_DOMAIN>
APP_LOCALE=bn
APP_FALLBACK_LOCALE=en
DB_CONNECTION=pgsql
DB_HOST=<internal host from step 3>
DB_PORT=5432
DB_DATABASE=shishupath
DB_USERNAME=shishupath
DB_PASSWORD=<the database password, copy it inside Coolify>
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
MAIL_MAILER=array
LOG_CHANNEL=stderr
LOG_LEVEL=warning
TRUSTED_PROXIES=127.0.0.1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16
SEARCH_INDEXING=false
```

To make the `APP_KEY`, run this on the server and copy the output straight
into Coolify. **Don't paste it back:**

```sh
echo "base64:$(openssl rand -base64 32)"
```

Don't deploy yet. That happens in step 7.

**Paste back:** the app's UUID (`<APP_UUID>`) and the variable **names** you
entered, without their values.

## Step 5: DNS

At your DNS provider, add an `A` record: `<TEST_DOMAIN>` → `<SERVER_IP>`. If
the server has IPv6, also add an `AAAA` record. If the provider proxies
traffic (Cloudflare's orange cloud), turn it off for now.

Check from your computer:

```sh
dig +short <TEST_DOMAIN>
```

**Expected:** `<SERVER_IP>`.
**Paste back:** the output.

## Step 6: host Nginx

On the server. Copy `docs/ops/nginx-test-site.conf` from the repo, and put in
your real domain and port:

```sh
nano /etc/nginx/sites-available/<TEST_DOMAIN>      # paste the file, replace placeholders
ln -s /etc/nginx/sites-available/<TEST_DOMAIN> /etc/nginx/sites-enabled/
nginx -t
```

Reload only if `nginx -t` says `syntax is ok` and `test is successful`:

```sh
systemctl reload nginx
certbot --nginx -d <TEST_DOMAIN>
nginx -t && systemctl reload nginx
```

Then check that the other sites still answer, one line for each live domain:

```sh
curl -s -o /dev/null -w '%{http_code}  <LIVE_DOMAIN>\n' https://<LIVE_DOMAIN>
```

**Expected:**
- Both `nginx -t` runs pass, and certbot says the certificate was deployed.
- The other sites answer as before.
- The test domain shows `502` until step 7, which is fine.

**Paste back:** all the output.

## Step 7: first deploy

In Coolify, open the app and choose **Deploy**. Wait for "Deployment is
Finished" and a healthy status.

On the server:

```sh
APP=$(docker ps --format '{{.Names}}' | grep <APP_UUID>)
docker logs "$APP" 2>&1 | tail -30          # migrations ran, NGINX + PHP-FPM running
docker exec "$APP" php artisan db:seed --force
docker exec -it "$APP" php artisan shishupath:create-staff
```

For the staff account:
- **Role:** admin.
- **Password:** type it yourself. It never appears on screen.
- After the first login, `/admin` asks you to set up 2-step sign-in with an
  authenticator app.

Check from **your computer**:

```sh
curl -s -o /dev/null -w 'up %{http_code}\n' https://<TEST_DOMAIN>/up
curl -s -o /dev/null -w 'home %{http_code}\n' https://<TEST_DOMAIN>/
curl -s -D - -o /dev/null https://<TEST_DOMAIN>/class-4/math/multiplication/equal-groups | grep -i -E '^HTTP|content-security|x-robots|x-frame|strict-transport|set-cookie|cache-control'
curl -s -o /dev/null -w 'admin %{http_code}\n' https://<TEST_DOMAIN>/admin/login
curl -m 5 -s -o /dev/null -w '%{http_code}\n' http://<SERVER_IP>:<PORT> || echo "app port not reachable (good)"
```

**Expected:**
- `up 200`, `home 200` and `admin 200`.
- The lesson's headers show `Content-Security-Policy` with
  `script-src 'none'`, `X-Robots-Tag: noindex, nofollow`,
  `X-Frame-Options: DENY` and HSTS, and **no** `Set-Cookie`.
- The last line says "not reachable".
- In a browser, sign in at `https://<TEST_DOMAIN>/admin` and set up the
  2-step sign-in.

**Paste back:** all the output, but not the staff password.

## Step 8: backups

1. **Make the bucket.** Create a private bucket named `shishupath-test-backups`.
   - **Backblaze B2:** set lifecycle to "keep only the last version".
   - **Cloudflare R2:** the defaults are fine.
2. **Make a key for that bucket only.**
   - **B2:** an application key limited to this bucket, read and write.
   - **R2:** an API token with Object Read & Write, limited to this bucket.
3. **Add the bucket in Coolify.** Go to **S3 Storages**, choose **+ Add**, and
   fill in:
   - the endpoint:
     - B2: `https://s3.<region>.backblazeb2.com`
     - R2: `https://<account-id>.r2.cloudflarestorage.com`, with region `auto`
   - the bucket name, the key and the secret

   Coolify tests the connection when you save.
4. **Schedule the backups.** On the database, open **Backups** and add a
   scheduled backup:
   - frequency `0 3 * * *`
   - "Save to S3" on, using that storage
   - keep **7** locally and **30** in S3
5. **Run one now** with **Backup Now**.

**Expected:**
- The backup run says success.
- A `.dmp` file appears in the bucket.

**Paste back:**
- the Backups tab's last run line
- the file name and size in the bucket

No keys.

## Step 9: restore drill (this is what "works" means for Phase 6)

Follow **Restore drill** in [backup-restore.md](backup-restore.md), steps 1–6.
Use the file from the bucket.

**Expected:** `REPORTS MATCH`.

**Paste back:** both report files and the diff result. They contain only
counts, dates and a fingerprint.

Claude then adds the drill to [restore-drills.md](restore-drills.md) and
closes Phase 6.

## Step 10 (Phase 7): audio plays on a phone

After Phase 7 is merged and deployed:

1. On a low-cost Android phone, open
   `https://<TEST_DOMAIN>/class-4/math/multiplication/equal-groups`.
2. Scroll to "শুনি ও বলি". Tap play on each line and check you hear it.
3. On a laptop in Chrome, open the same page and press F12. In the
   **Network** tab, set the speed to **Slow 3G**. Reload, then tap each play
   button.
4. Check where the clips came from and how big they are:

   ```sh
   curl -s https://<TEST_DOMAIN>/class-4/math/multiplication/equal-groups | grep -o '/audio/[0-9a-f]*\.mp3' | head -1
   curl -s -o /dev/null -w '%{http_code} %{size_download} bytes %{time_total}s\n' https://<TEST_DOMAIN><PATH FROM ABOVE>
   ```

**Expected:**
- Every line plays when tapped.
- On Slow 3G, sound starts within about 2 seconds of the tap.
- The curl prints `200` and less than 20000 bytes.

**Paste back:** what you heard on the phone (all lines, or which ones
failed), and the curl output.

---

## Undo

If something goes wrong:
- **The Nginx change:**

  ```sh
  rm /etc/nginx/sites-enabled/<TEST_DOMAIN>
  nginx -t && systemctl reload nginx
  ```

  The other sites are untouched.
- **The app or database:** stop or delete them in Coolify. They own no host
  ports except `127.0.0.1:<PORT>`.
- **Anything worse:** restore the step 1 Contabo snapshot.
