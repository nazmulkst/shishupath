# Parent accounts: email, Google and SMS setup

Parents can't finish signing up until the site can send email
(`MAIL_*` in `shared/.env`). Google sign-in is optional:
its button stays hidden until both keys are set. Sign-in by mobile number
stays hidden until an SMS driver is set.

Set all values in `/var/www/shishupath/shared/.env` on the server
(`sudo -iu shishupath nano /var/www/shishupath/shared/.env`), then apply them as
[DEPLOY.md](../DEPLOY.md) → 6 says. Never paste a password or secret into chat or GitHub.

## Email

Use any provider that gives SMTP details. Set up SPF and DKIM for the sending
domain as the provider explains, or the mail lands in spam.

```
MAIL_MAILER=smtp
MAIL_HOST=<from the provider>
MAIL_PORT=587
MAIL_USERNAME=<from the provider>
MAIL_PASSWORD=<from the provider>
MAIL_FROM_ADDRESS=<an address on your domain>
```

- `APP_URL` must be the site's real `https://` address: links in emails use it.
- Never use `MAIL_MAILER=log` on a server. It writes addresses and sign-in
  links to the log.
- Turn off open and click tracking at the provider. We allow no outside
  tracking.

Check: open an account at `/register` with your own address. The email
arrives, and its link opens your page.

## Google

1. In the Google Cloud console, create a project and fill in the OAuth
   consent screen. The privacy policy address is `<APP_URL>/privacy`.
   The only scopes are `openid` and `email`.
2. Create an OAuth client of type **Web application**. The one allowed
   redirect address is `<APP_URL>/auth/google/callback`.
3. Set `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET` in `shared/.env`.

A new domain needs its own redirect address here.

## SMS (mobile number sign-in)

A parent types a Bangladeshi mobile number and gets a six-digit code by SMS.
The first right code opens the account. Later they can add a password and
sign in with number and password, without SMS.

```
SMS_DRIVER=alpha
SMS_DAILY_LIMIT=300
ALPHA_SMS_API_KEY=<from the API page of the Alpha SMS panel>
ALPHA_SMS_SENDER_ID=
```

- The provider is Alpha SMS (https://sms.bd/api). Leave `ALPHA_SMS_SENDER_ID`
  empty unless Alpha SMS has approved a sender name for us: an unapproved
  one makes every message fail. Without it, codes come from a number.
- The code text is Bangla and stays under 70 letters, so each code costs
  one SMS. Keep a low balance and a spending alert in the Alpha SMS panel.
- If sending fails, the log says "A sign-in SMS could not be sent." with
  Alpha SMS's error number: 405 wrong key, 416 number refused, 417 no
  balance. The log never holds the number or the code.
- Leave `SMS_DRIVER` empty to hide the phone buttons.
- Never use `SMS_DRIVER=log` on a server. It writes numbers and codes to the
  log, and it refuses to send when `APP_ENV=production`.
- `SMS_DAILY_LIMIT` is how many codes the whole site may send in 24 hours.
  When it is reached, phone sign-in pauses and the log says
  "The daily limit of SMS codes was reached". Raise it if real parents meet
  it; set a spending limit at the provider as well.
- Built-in limits: Bangladeshi mobile numbers only (+8801[3-9]…); one code a
  minute and five a day per number; five codes a minute and 30 an hour per
  internet address; a code works for ten minutes, once, and dies after five
  wrong tries; only the newest code works. Codes and numbers in the
  `phone_codes` table are keyed hashes and are deleted after two days.

Check: with the driver set, open `/phone`, type your own number, and sign
in with the code. Then set a password from the account page and sign in at
`/login/phone`.

## Rules built into the code

- Staff can't use the parents' sign-in, password reset, Google or SMS codes. They use
  `/admin`, where the authenticator check is.
- Staff can't see children's profiles. There is no admin page for them.
- If the meaning of the consent text in `lang/bn/parents.php` changes, change
  `Consent::CURRENT_VERSION` too. Parents are then asked again.
- `lang/bn/privacy.php` says backups go after about 30 days. If the backups kept
  (`KEEP_*` in `deploy/backup.sh`) change, change that text too.
