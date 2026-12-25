# শিশুপাঠ (Shishupath): launch runbook

- **What:** the site moves from the test address (shishupath.lendenerp.com) to **https://shishupath.com** and opens to the public: search engines may list it, and parents and schools are told about it.
- **Who:** the owner runs it. The person who did the deploy (docs/DEPLOY.md) does the server steps. Allow about 2 hours on launch day, plus 10 minutes a day for the first week.
- **The same server, database and content.** Nothing is reinstalled. Parent accounts made on the test site, including the trial parents', carry over. Those parents sign in once more on the new address.

Server commands are explained in docs/DEPLOY.md. This runbook says **when** to do each step and what to check. Never paste a password, key or `.env` value into chat or GitHub.

---

## 1. Go or no-go

Launch only when every box is ticked. If one cannot be ticked, write down why and who agreed, or move the date.

### Content

- [ ] Every Math chapter that will show at launch has all its lessons and its quiz **published**, each checked with docs/content-review.md. A chapter with no published lesson shows as **শীঘ্রই আসছে** (coming soon) and cannot be opened. Decide whether launching with some chapters still to come is acceptable.
- [ ] No sample or placeholder content is live. This includes the multiplication chapter's placeholder English clip, made with the espeak-ng voice: replace it with checked audio before the trial (the seeder says so), and confirm here that it is gone.
- [ ] Every content problem from the trial's problem log is fixed and republished.

### Trial

- [ ] docs/trial/report.md exists, and every **must-pass** box in docs/trial/TRIAL.md section 6 is ticked.

### Server and data

- [ ] Nightly backups arrive, the healthchecks.io check is green, and B2 keeps no old versions (DEPLOY.md section 4).
- [ ] A **full** restore drill passed within the last month (DEPLOY.md section 5, step 3), and it is logged in docs/ops/restore-drills.md.
- [ ] Every box in DEPLOY.md section 11 (security checklist) is ticked, except `SEARCH_INDEXING`, which changes on launch day.
- [ ] Each "Accepted for now" item in docs/security-review.md has been read again, and the owner still accepts it.
- [ ] Free disk space is above 20% (`df -h /`), and the server is not swapping (`free -h`).

### People and accounts

- [ ] Every staff account has 2-step sign-in. Accounts of people who no longer edit are removed. No shared or test staff accounts.
- [ ] Parent accounts that staff made for testing are deleted (sign in as each one: **parent page → delete account**). Trial parents' accounts stay unless the parent asked for deletion.
- [ ] **Privacy contact.** The privacy page tells parents what is stored and how to delete it, but gives no address to write to. Decide on one, for example privacy@shishupath.com, and have it added to the privacy page before launch. Parents of children should be able to reach a person.
- [ ] One person is named to read that inbox and answer within a week.

## 2. One week before

- [ ] **Domain:** shishupath.com is registered to the owner, auto-renew is on, and the registrar account has 2-step sign-in.
- [ ] **DNS, prepared:** at the shishupath.com DNS provider, create `A @` and `A www` pointing to the server's IP, with a **TTL of 300 seconds**. If the provider is Cloudflare, set both to **DNS only**, not proxied: the certificate needs the real server, and the rate limits need each visitor's real address.
- [ ] **Email for the new domain:** the mail provider is set up for shishupath.com, with SPF, DKIM and a DMARC record (`p=none` is fine to start). Send a test message from the new `MAIL_FROM_ADDRESS` to a Gmail address and check that it lands in the inbox, not spam.
- [ ] **Google sign-in:** in the Google Cloud console, add `https://shishupath.com/auth/google/callback` to the allowed redirect addresses. Keep the old one until the launch is done. Update the app name, home page and privacy page links on the consent screen to shishupath.com.
- [ ] **Alpha SMS:** there is enough balance for the first month. As a rough guide, budget two messages for each parent you expect to sign up by phone. If a sender ID was approved, it is in `ALPHA_SMS_SENDER_ID`.
- [ ] **Uptime:** prepare a second UptimeRobot monitor for `https://shishupath.com/up`, paused until launch day.
- [ ] **Announcement written:** a short message for parents and schools in Bangla with the address, what the site is (free, no ads, no child login) and the privacy link. Do not send it yet.
- [ ] **A quiet launch slot:** pick a time when few people use the server's other sites, for example early morning in Dhaka. Nginx stops for about 10 seconds during the certificate step, and that affects LendenERP and Safe International too. Tell their users if needed.

## 3. Launch day

Work through the steps in order. Tick each one before moving on.

### Before the switch (20 minutes)

1. [ ] **Contabo snapshot** of the server, named with the date. This is the fallback for everything below.
2. [ ] **Backup now** and check that it arrived (DEPLOY.md section 4, setup step 4):
   ```bash
   sudo /var/www/shishupath/current/deploy/backup.sh
   ```
3. [ ] **Latest release:** main is deployed, and the test site works. That includes the old-address worker cleanup in `deploy/nginx/shishupath-redirect.conf`, which install.sh copies to the server in step 5.
4. [ ] **DNS answers:** on your Mac, both names print the server's IP.
   ```bash
   dig +short shishupath.com
   dig +short www.shishupath.com
   ```

### The switch (15 minutes)

5. [ ] **Move the site:** follow DEPLOY.md section 8, steps 2 to 4. Install with the new names, set `APP_URL=https://shishupath.com` and the new `MAIL_FROM_ADDRESS` in `shared/.env`, apply them, then remove the old certificate. Do the `.env` change right after the install: until then, the app turns away requests for the new name.
   - Leave `SEARCH_INDEXING=false` for now. It changes in step 8, after the checks.
6. [ ] **Server checks** (DEPLOY.md section 8, step 6, plus these):
   ```bash
   curl -s -o /dev/null -w '%{http_code}\n' https://shishupath.com/up            # 200
   curl -sI https://shishupath.lendenerp.com/class-4/math | grep -i location   # https://shishupath.com/class-4/math
   curl -sI https://www.shishupath.com | grep -i location                      # https://shishupath.com/
   curl -sI http://shishupath.com | grep -i location                           # https://shishupath.com/
   curl -s -D - -o /dev/null https://shishupath.com/class-4/math/multiplication/equal-groups \
     | grep -i -E '^HTTP|content-security|strict-transport|set-cookie|cache-control'
   ```
   The last check shows `Content-Security-Policy`, `Strict-Transport-Security`, `Cache-Control: max-age=300, public`, and **no** `Set-Cookie`.

   The old address answers its service-worker check with a cleanup worker that deletes chapters saved there:
   ```bash
   curl -s https://shishupath.lendenerp.com/service-worker | head -1    # self.addEventListener('install', …
   ```
7. [ ] **On a phone** (Android, Chrome, mobile data, not Wi-Fi):
   - [ ] The home page, a chapter, a lesson with audio, practice (one right answer and one wrong answer), and the quiz all work.
   - [ ] Save a chapter, switch on airplane mode, and open a lesson from it.
   - [ ] Register a new parent with email; the confirmation email arrives from the new address. Then add a child profile.
   - [ ] Sign in with Google.
   - [ ] Sign in with a mobile number and SMS code.
   - [ ] /admin: sign in with 2-step sign-in and open a lesson. Do not change anything.
   - [ ] https://lendenerp.com and https://safecany.com still work.

   Delete the test parent account afterwards.

### Opening up (10 minutes)

8. [ ] **Let search engines in:** set `SEARCH_INDEXING=true` in `shared/.env` and apply it (DEPLOY.md section 6). Check that the header is gone:
   ```bash
   curl -sI https://shishupath.com | grep -i x-robots     # prints nothing
   ```
9. [ ] **Monitoring:** start the shishupath.com UptimeRobot monitor and delete the old one.
10. [ ] **Google sign-in:** remove the old test-site redirect address from the Google console.
11. [ ] **Optional: Google Search Console.** Add shishupath.com with a DNS TXT record (no script on the site), and submit `https://shishupath.com/`. This only helps Google find the site; it adds no tracking to the pages.
12. [ ] **Send the announcement.** Send the trial parents a separate thank-you message: they sign in once more at the new address, and they need to save chapters again.
13. [ ] **Note the launch** in docs/ops/launch-log.md: the date, who ran it, the snapshot name, and anything that went differently from this runbook.

## 4. If something goes wrong

Decide calmly. Most problems have a small fix, and a full rollback is the last resort.

| What you see | What to do |
|---|---|
| The new name doesn't resolve, or the certificate step fails | Install stops before it touches Nginx, so the test site still works. Fix DNS, wait, and run step 5 again. |
| **400 Bad Request** on shishupath.com | `APP_URL` is still the old address. Set it and apply it (DEPLOY.md section 10). |
| Pages work, but email, Google or SMS sign-in fails | Leave the site up. Fix that service (DEPLOY.md section 7). Parents can use another sign-in method meanwhile. |
| 500 errors or a broken release | Roll back the release (DEPLOY.md section 6, Rollback). The domain stays. |
| Something serious that can't be fixed within the hour | Turn on maintenance mode (DEPLOY.md section 6). If the move itself is the problem, put the old names back: run install.sh with `APP_HOST=shishupath.lendenerp.com` and no `REDIRECT_HOSTS`, set `APP_URL` back, and apply. As a last resort, restore the Contabo snapshot. That also rolls back the other two sites, so agree it with their owners first. |
| Lots of "too many tries" for parents | Check that DNS is "DNS only" and not proxied. If real parents still hit the limits, raise them (docs/security-review.md, per-address limits). |

## 5. The first week

Every day, about 10 minutes:

- [ ] UptimeRobot shows no outages. The healthchecks.io backup check is green.
- [ ] Read the app log for new errors:
  ```bash
  sudo tail -n 50 /var/www/shishupath/shared/storage/logs/laravel-$(date -u +%F).log
  ```
  A warning about the **SMS daily budget** means many codes are being sent. Check whether that is real use or someone abusing the form.
- [ ] Check the Alpha SMS balance.
- [ ] Check the server: `free -h`, `df -h /`, and the slow log (`/var/log/php8.4-fpm-shishupath.slow.log`).
- [ ] Read the privacy inbox and parents' messages. Put each problem in the same list as the trial's problem log.
- [ ] **Staff only publish; no deploys** in the first three days, unless something is broken.

At the end of the week:

- [ ] Run a restore drill (`restore.sh --test`).
- [ ] Set the DNS TTL back to an hour or more.
- [ ] Write a short note in docs/ops/launch-log.md: what went well, what broke, and what to fix next.

## 6. After launch

- **Phase 15 is done** when the site has run for a week without an unfixed problem from section 4, and the end-of-week checks above are complete.
- Next, in docs/PLAN.md order: the **English chapter** (with a small trial of its own, using docs/trial/TRIAL.md), then more subjects and classes. Each new phase follows the same rules: one phase, one PR.
- **Every month:** a restore drill, the Alpha SMS balance, and a check that backups keep nothing older than about 30 days.
- **Every year:** renew the domain, review staff accounts and docs/security-review.md, and shred the trial consent forms (docs/trial/TRIAL.md section 2).
