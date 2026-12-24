# Local OAuth Verification Demo on macOS

This procedure opens the existing Laravel Web Analytics dashboard against the prepared disposable SQLite database. It does not use the default local database, staging database, or production database. It does not enable Measurement Protocol or scheduled production reporting.

## Before Recording

1. Connect the Mac to a stable network.
2. Close email, password-manager, notifications, developer tools, and unrelated tabs.
3. Use a clean Chrome profile for the recording.
4. Set the Google consent-screen language to English.
5. Crop or blur the browser address bar whenever it contains an OAuth callback query. Never record the authorization URL, callback authorization code, client JSON, credential JSON, `.env`, logs, passwords, or terminal history.
6. Confirm these files exist without opening their contents:

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/artisan_leather/backend
test -f storage/app/private/google-reporting-oauth-verification-20261218.json && echo "OAuth credential: ready"
test -f /private/tmp/artisan-oauth-demo.sqlite && echo "Disposable demo database: ready"
```

If the disposable database is missing after a restart, stop. Do not point the demo at the default database. Rebuild the isolated demo database through the approved preparation workflow.

## Terminal 1 — Create a Temporary Local Demo Login

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/artisan_leather/backend
read -s -p "Temporary demo password: " DEMO_PASSWORD; echo

APP_ENV=local \
DB_CONNECTION=sqlite \
DB_DATABASE=/private/tmp/artisan-oauth-demo.sqlite \
CACHE_STORE=array \
SESSION_DRIVER=file \
QUEUE_CONNECTION=sync \
DEMO_ADMIN_PASSWORD="$DEMO_PASSWORD" \
php artisan tinker --execute='\
$user = App\Models\User::firstOrNew(["email" => "oauth-demo@localhost.invalid"]); \
$user->forceFill(["name" => "OAuth Verification Demo", "password" => env("DEMO_ADMIN_PASSWORD"), "is_admin" => true])->save();'

unset DEMO_PASSWORD
```

The temporary account exists only in the disposable SQLite database.

## Terminal 1 — Start the Isolated Dashboard

```bash
APP_ENV=local \
APP_DEBUG=false \
APP_URL=http://127.0.0.1:8010 \
DB_CONNECTION=sqlite \
DB_DATABASE=/private/tmp/artisan-oauth-demo.sqlite \
CACHE_STORE=array \
SESSION_DRIVER=file \
QUEUE_CONNECTION=sync \
MAIL_MAILER=array \
GOOGLE_REPORTING_ENABLED=false \
GA4_MEASUREMENT_ENABLED=false \
GA4_ALLOW_NON_PRODUCTION_EVENTS=false \
php artisan serve --host=127.0.0.1 --port=8010
```

Keep this terminal running but exclude it from the recording.

## Browser — Open the Dashboard

1. Open `http://127.0.0.1:8010/admin/login`.
2. Sign in with:
   - Email: `oauth-demo@localhost.invalid`
   - Password: the temporary password entered above.
3. Open `http://127.0.0.1:8010/admin/web-analytics`.
4. Confirm the page title is **Web Analytics**.
5. Confirm the dashboard shows sessions, users, Google clicks, Google impressions, CTR, visitors trend, search performance, devices, countries, top pages, and top search keywords.
6. Do not present order or revenue figures as Google API data; those values come from the local application database.

## Terminal 2 — Start the Fresh OAuth Consent Flow for Recording

Use a new output filename because the authorization command refuses to overwrite credentials.

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/artisan_leather/backend

CLIENT_FILE="$HOME/Downloads/client_secret_58268940893-96s9i7vq1gr85fn4vdho9kos5co9c3k6.apps.googleusercontent.com.json"
OUTPUT_FILE="storage/app/private/google-reporting-oauth-video-$(date +%Y%m%d-%H%M%S).json"

php artisan google:authorize-reporting \
  --client="$CLIENT_FILE" \
  --output="$OUTPUT_FILE"
```

The command requests exactly:

- `https://www.googleapis.com/auth/analytics.readonly`
- `https://www.googleapis.com/auth/webmasters.readonly`

Recording safety:

1. Do not record the terminal when it displays the authorization URL.
2. Open the URL in the clean Chrome profile.
3. Show the complete English Google consent screen and both read-only permissions.
4. Approve access using the authorized Artisan Leather account.
5. When the localhost success page appears, crop or blur the address bar because its query may contain a short-lived authorization code.
6. Show only the page message **Authorization received**.
7. Return to the already-open Web Analytics dashboard.

## Optional Read-Only Refresh Before the Dashboard Segment

Run this outside the recorded area, using the newly generated file path in `GOOGLE_OAUTH_CREDENTIALS_PATH`. It writes only synchronized aggregate reporting rows to the disposable SQLite database.

```bash
APP_ENV=local \
DB_CONNECTION=sqlite \
DB_DATABASE=/private/tmp/artisan-oauth-demo.sqlite \
CACHE_STORE=array \
SESSION_DRIVER=file \
QUEUE_CONNECTION=sync \
GOOGLE_AUTH_MODE=oauth \
GOOGLE_OAUTH_CREDENTIALS_PATH="$OUTPUT_FILE" \
GA4_PROPERTY_ID=543173496 \
SEARCH_CONSOLE_SITE_URL=https://artisanleatherom.com/ \
GOOGLE_REPORTING_ENABLED=true \
GA4_MEASUREMENT_ENABLED=false \
GA4_ALLOW_NON_PRODUCTION_EVENTS=false \
php artisan tinker --execute='\
App\Jobs\Analytics\SyncGoogleAnalyticsJob::dispatchSync(); \
App\Jobs\Analytics\SyncSearchConsoleJob::dispatchSync();'
```

Refresh the dashboard afterward. This does not send GA4 events and does not modify the Google properties.

## Stop and Clean Up

1. Stop the local server with `Control-C`.
2. Close the clean Chrome profile.
3. Keep the reviewed evidence screenshots protected under `storage/app/private/oauth-verification-evidence/`.
4. Do not upload credential JSON files to YouTube, Google verification forms, Git, chat, or shared storage.
5. Decide whether to retain or securely remove the video-only credential after the verification recording. Revoking the grant from the Google Account invalidates future refresh attempts.

