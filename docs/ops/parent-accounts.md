# Parent accounts: email and Google setup

Parents can't finish signing up until the site can send email. The runbook
sets `MAIL_MAILER=array`, which sends nothing. Google sign-in is optional:
its button stays hidden until both keys are set.

Set all values in Coolify, on the app's **Environment Variables** tab, then
redeploy. Never paste a password or secret into chat or GitHub.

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
3. Set `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET` in Coolify.

A new domain needs its own redirect address here.

## Rules built into the code

- Staff can't use the parents' sign-in, password reset or Google. They use
  `/admin`, where the authenticator check is.
- Staff can't see children's profiles. There is no admin page for them.
- If the meaning of the consent text in `lang/bn/parents.php` changes, change
  `Consent::CURRENT_VERSION` too. Parents are then asked again.
- `lang/bn/privacy.php` says backups go after about 30 days. If the number of
  backups kept in Coolify changes, change that text too.
