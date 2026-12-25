# Security review (Phase 15)

Done 25 December 2026, before the test site at shishupath.lendenerp.com
gets real users. Three separate read-only reviews covered parent accounts,
staff and the admin panel, and the public pages with their setup. Each finding
below was checked against the code before it was fixed.

No critical or high findings. No one could reach another parent's child,
take over an account, run script in a page, or publish as an editor.
`composer audit` and `npm audit` found nothing.

## Fixed in this phase

| Finding | Fix | Test |
|---|---|---|
| Editors could change a live chapter's title, summary, course or address with no review: chapters have no drafts | Once a chapter has a live lesson, only reviewers and admins edit it | `ReviewGateTest` |
| Editors could move a live lesson (chapter, slug, order) with no review: those columns are read live | Refused for editors while the lesson is live; text edits still wait for review | `ReviewGateTest` |
| A reviewer could publish content changed after they opened it | The edit page remembers the lesson's revision; publishing locks the row and refuses if it changed | `ReviewGateTest` |
| Removed lesson blocks left no audit row | Blocks are deleted one by one, so each is logged | `ReviewGateTest` |
| One internet address could use up the site's daily SMS budget | 20 codes a day per address; one site-wide lock around the count; a log warning at half the budget | `PhoneSignInTest` |
| One parent's password could be guessed from many addresses | Also 30 tries an hour per account | `ParentSignInTest` |
| A parent without a password (Google or SMS only) could set one or delete the account on a phone left signed in | Needs a sign-in in the last 15 minutes (or a fresh SMS code); otherwise signs out and asks again | `ParentSignInTest`, `PhoneSignInTest` |
| Progress items could carry very long lists | Items with more than 100 right answers or 50 quiz answers are skipped | `SaveProgressTest` |
| The SMS log driver refused only `APP_ENV=production` | It now works only in `local` and `testing` | `PhoneSignInTest` |
| Other `lendenerp.com` subdomains could set our session cookie | On HTTPS the cookie is named `__Host-…`, which no sibling can set | `HardeningTest` |
| A forged `Host` header reached links and form addresses | Only `APP_URL`'s host is answered | `HardeningTest` |
| Quiz and practice answers (no script) had no rate limit | 60 posts a minute per address; pages themselves are not limited | `HardeningTest` |
| Any old quiz version could be shown again by posting its number | Only the live version, or one replaced in the last 30 minutes | `HardeningTest` |
| No real SMS provider | Alpha SMS driver (`SMS_DRIVER=alpha`), key sent by POST, no number or code in errors | `AlphaSmsTest` |

## Done in the deploy (Phase 15b, docs/DEPLOY.md)

- **Backups:** encrypted with age before they leave the server, and kept about 30 days to match the privacy page. Drills restore on the server, never on a laptop. Still to set by hand: B2 keeps no old versions (DEPLOY.md → 4).
- **Nginx:** 2 MB request limit (PHP 4 MB). Visitors' `X-Forwarded-*` headers are dropped before PHP. Unknown hosts never reach this site (Nginx picks sites by name). The app answers only `APP_URL`.
- **No proxy in between:** Nginx talks to PHP-FPM directly, so `TRUSTED_PROXIES` stays empty and per-address limits see real addresses. The DNS record must stay "DNS only" if Cloudflare is used.
- **HSTS** (one year, this host only) is sent by the app on HTTPS.
- **`.env` template:** `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, no `SESSION_COOKIE` (so the cookie is `__Host-…`), SMS never `log`.
- **Its own Linux user, PHP pool and database role** (not a superuser), next to the other sites.
- **Moving to shishupath.com:** the install script redirects the old host (DEPLOY.md → 8).
- **Docker image and Coolify files removed.** CI now installs and runs the app the deploy way, and checks the deploy scripts with shellcheck.

## Accepted for now

- **The sign-up form says when an email already has an account.** Hiding it
  needs a fake sign-up flow. It is limited to 20 tries a minute per address,
  and an account on a learning site is not sensitive.
- **Recycled mobile numbers.** In Bangladesh an old number can go to a new
  person, who could then sign in by SMS code. This comes with SMS sign-in.
  Parents can add an email or a password.
- **Self-review loophole.** A reviewer who wrote a lesson can publish it once
  an editor has made any later edit. That needs two people working together,
  and the audit log shows it.
- **Per-address limits and CGNAT.** Many mobile users share one address. The
  limits are loose for this reason; if real parents hit them, raise them.
