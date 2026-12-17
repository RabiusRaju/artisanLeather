# Google Reporting OAuth Runbook

This runbook configures unattended, read-only GA4 Data API and Search Console reporting for Artisan Leather. It does not replace storefront GA4, Google Tag Manager, Clarity, cookie consent, or Measurement Protocol configuration.

## Google Auth Platform

Use the existing Google Cloud project `artisan-leather-499016`.

1. Open Google Auth Platform in the existing project.
2. Confirm the application name and support email are accurate.
3. Choose `Internal` when the authorizing account belongs to the same Google Workspace organization. Otherwise use `External` and publish the application after verification; do not leave a long-lived production refresh token attached to an External app in Testing status.
4. Add only these data-access scopes:
   - `https://www.googleapis.com/auth/analytics.readonly`
   - `https://www.googleapis.com/auth/webmasters.readonly`
5. Create an OAuth client with application type `Desktop app`.
6. Download the client JSON to the owner's computer. Do not place it in the repository.
7. The authorizing Google user must be able to read the required GA4 property and the Search Console URL-prefix property `https://artisanleatherom.com/`.

The existing service account and the organization policy that blocks service-account key creation remain unchanged.

### Testing status and production authentication

For an External OAuth app whose publishing status remains `Testing`, Google refresh tokens for scopes outside basic profile access can expire after seven days. That mode is suitable only for short staging validation and will make unattended reporting unreliable.

The permanent production plan is:

1. Keep the existing Desktop OAuth client and the two read-only scopes only.
2. If the authorizing account belongs to the project's Google Workspace organization, use an `Internal` audience where available.
3. Otherwise complete the Google Auth Platform requirements and move the existing OAuth app to `In production` before generating the production refresh token.
4. Generate a fresh production authorized-user credential after the publishing status is permanent; do not promote the temporary staging credential file.
5. Install the production credential independently under `/etc/artisan-leather/` with owner `root`, application group read access, and no world permissions.
6. Revoke and replace the credential if the authorizing account changes, access is removed, or compromise is suspected.

Publishing the OAuth app does not publish website content, alter GA4/GTM tracking, or grant additional API scopes. Refresh tokens can still be revoked by the user or invalidated by account/security changes, so monitor sanitized `invalid_grant` failures.

## One-Time Local Authorization

Run from `backend/` on a trusted computer with a browser:

```bash
mkdir -p storage/app/private
chmod 700 storage/app/private
php artisan google:authorize-reporting \
  --client=/absolute/path/to/downloaded-desktop-client.json \
  --output=storage/app/private/google-reporting-oauth.json
```

The command:

- binds only to `127.0.0.1`;
- uses a random state value and PKCE S256;
- requests only the two approved read-only scopes;
- waits up to five minutes for the loopback callback;
- writes only the client ID, client secret, and refresh token;
- refuses to overwrite an existing file or write inside `public/`;
- writes the output with permission `600`.

Never paste the authorization URL, code, client secret, refresh token, or generated JSON into chat, logs, tickets, Git, or deployment output.

## VPS Installation

Create a protected directory outside the web root and transfer the generated file through SSH/SCP:

```bash
sudo install -d -o root -g www-data -m 750 /etc/artisan-leather
sudo install -o root -g www-data -m 640 \
  /secure/upload/google-reporting-oauth.json \
  /etc/artisan-leather/google-reporting-oauth.json
```

Production environment variables:

```env
GOOGLE_AUTH_MODE=oauth
GOOGLE_OAUTH_CREDENTIALS_PATH=/etc/artisan-leather/google-reporting-oauth.json
GA4_PROPERTY_ID=NUMERIC_GA4_PROPERTY_ID
SEARCH_CONSOLE_SITE_URL=https://artisanleatherom.com/
GOOGLE_REPORTING_ENABLED=true
```

Measurement Protocol remains independently controlled:

```env
GA4_MEASUREMENT_ID=G-XXXXXXXXXX
GA4_API_SECRET=PROTECTED_SECRET
GA4_MEASUREMENT_ENABLED=true
GA4_ALLOW_NON_PRODUCTION_EVENTS=false
```

Staging defaults must remain:

```env
GOOGLE_REPORTING_ENABLED=false
GA4_MEASUREMENT_ENABLED=false
GA4_ALLOW_NON_PRODUCTION_EVENTS=false
```

If staging reporting is temporarily required, use separately approved test analytics resources. Never enable production event delivery from staging.

After environment changes:

```bash
php artisan config:cache
php artisan queue:restart
```

## Worker and Scheduler

Run one persistent worker for each environment under a process supervisor:

```bash
php artisan queue:work --sleep=3 --tries=5 --timeout=120
```

Run the Laravel scheduler every minute from the matching application directory:

```cron
* * * * * cd /var/www/artisanleather/backend && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

Do not point the production cron or worker at the staging directory, or vice versa.

## Validation

1. Confirm `php artisan about --only=environment` reports the intended environment.
2. Confirm `php artisan schedule:list` shows GA4 hourly and Search Console daily only when `GOOGLE_REPORTING_ENABLED=true`.
3. Dispatch one reporting job manually during an approved maintenance window.
4. Confirm the relevant `analytics.*_last_sync` setting updates.
5. Confirm no credential values appear in `storage/logs/analytics.log`.
6. Confirm Search Console recognizes the exact URL-prefix property including the trailing slash.
7. Confirm staging schedules and Measurement Protocol delivery remain disabled.

An `invalid_grant` error means the refresh token expired or was revoked. Re-run the one-time authorization command and replace the protected credential file; do not weaken OAuth or organization security policies.

## Rollback

1. Set `GOOGLE_REPORTING_ENABLED=false` and `GA4_MEASUREMENT_ENABLED=false`.
2. Run `php artisan config:cache` and `php artisan queue:restart`.
3. Keep the credential file protected while investigating, or revoke the OAuth grant from the authorizing Google account if compromise is suspected.
4. Restore `GOOGLE_AUTH_MODE=service_account` only when a valid, policy-compliant service-account credential source exists.
5. Reverting application code requires no database rollback or migration.

Disabling backend reporting does not remove or alter browser-side GA4, GTM, Clarity, consent, historical analytics data, orders, or SEO configuration.
