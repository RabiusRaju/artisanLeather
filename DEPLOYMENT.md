# Deploying Artisan Leather to Hostinger VPS via GitHub Actions

## Server setup (already done)

- **VPS**: Hostinger KVM 1, Ubuntu 24.04, IP `69.62.78.34`
- **Stack installed**: PHP 8.3 (+ extensions), MySQL, Composer, Node.js 22, Caddy
- **Database**: `artisan_leather` / user `artisan_user` (MySQL, localhost)
- **App directories**:
  - `/var/www/artisanleather/backend` — Laravel app (rsynced by CI)
  - `/var/www/artisanleather/frontend` — React static build (rsynced by CI)
- **`.env`**: created manually at `/var/www/artisanleather/backend/.env` (never touched by CI —
  `--exclude='.env'` in the rsync step keeps secrets off GitHub)
- **Caddy**: configured at `/etc/caddy/Caddyfile`, automatic HTTPS via Let's Encrypt for:
  - `artisanleatherom.com` / `www.artisanleatherom.com` → serves `frontend/` (SPA fallback to `index.html`)
  - `api.artisanleatherom.com` → serves `backend/public` via PHP-FPM
- **DNS**: A records for `@`, `www`, `api` all point to `69.62.78.34`
- **Deploy SSH key**: dedicated ed25519 keypair (`artisan_deploy_key`) added to `root`'s
  `~/.ssh/authorized_keys`, used only by GitHub Actions (separate from your personal access —
  revocable independently)

## Two GitHub Actions workflows

- `.github/workflows/deploy-frontend.yml` — builds the React app (`npm run build` with
  `VITE_API_BASE_URL` baked in), rsyncs `frontend/dist/` over SSH to `/var/www/artisanleather/frontend`
- `.github/workflows/deploy-backend.yml` — runs `composer install --no-dev`, rsyncs the Laravel
  app over SSH to `/var/www/artisanleather/backend` (excluding `.env` and runtime storage dirs),
  then SSHes in to run `migrate --force`, `config:cache`, `route:cache`, `view:cache`,
  `filament:optimize`, `storage:link`, `queue:restart`

Both trigger on push to `main` (only when their folder changes) and can be run manually from the
GitHub **Actions** tab (`workflow_dispatch`).

## Staging deployment

The staging workflows deploy pushes to `dev` without changing production:

- `.github/workflows/deploy-staging-frontend.yml` builds the storefront with
  `https://api-staging.artisanleatherom.com/api/v1` and deploys it to
  `/var/www/artisanleather-staging/frontend`.
- `.github/workflows/deploy-staging-backend.yml` deploys Laravel to
  `/var/www/artisanleather-staging/backend` and refuses to migrate unless the server `.env`
  contains `APP_ENV=staging`, `DB_DATABASE=artisan_leather_staging`, and the staging API URL.

The staging backend `.env` must include:

```env
APP_ENV=staging
APP_DEBUG=false
APP_URL=https://api-staging.artisanleatherom.com
DB_DATABASE=artisan_leather_staging
MAIL_MAILER=log
QUEUE_CONNECTION=sync
SESSION_DOMAIN=null
SESSION_COOKIE=artisan_leather_staging_session
CORS_ALLOWED_ORIGINS=https://staging.artisanleatherom.com
```

Protect both staging hosts with Caddy basic authentication and an
`X-Robots-Tag: noindex, nofollow, noarchive` response header. Do not use the production database,
mail transport, analytics, or payment credentials in staging.

## GitHub repository secrets to add

Go to **GitHub repo → Settings → Secrets and variables → Actions → New repository secret**:

| Secret | Value |
|---|---|
| `VITE_API_BASE_URL` | `https://api.artisanleatherom.com/api/v1` |
| `HOSTINGER_SSH_HOST` | `69.62.78.34` |
| `HOSTINGER_SSH_PORT` | `22` |
| `HOSTINGER_SSH_USERNAME` | `root` |
| `HOSTINGER_SSH_PRIVATE_KEY` | full contents of `artisan_deploy_key` (the **private** key, including `-----BEGIN/END-----` lines) |
| `HOSTINGER_BACKEND_REMOTE_DIR` | `/var/www/artisanleather/backend` |
| `HOSTINGER_FRONTEND_REMOTE_DIR` | `/var/www/artisanleather/frontend` |

## First deploy

1. Add all the secrets above.
2. Push to `main` (or trigger both workflows manually from the **Actions** tab).
3. Watch the run logs:
   - Frontend job: `npm ci` → `npm run build` → rsync `dist/` to the server
   - Backend job: `composer install --no-dev` → rsync app → SSH in and run
     `migrate --force`, cache commands, `storage:link`, `queue:restart`
4. Visit `https://api.artisanleatherom.com/admin` to confirm the Filament panel loads
   (Caddy auto-provisions the SSL cert on first request — may take a few seconds).
5. Visit `https://artisanleatherom.com` to confirm the storefront loads and can reach the
   API (check browser DevTools → Network tab for failed CORS / 404s on `/api/v1/...`).

## Notes

- `config/cors.php` whitelists `https://artisanleatherom.com` and `https://www.artisanleatherom.com`
  — update it if you ever add more frontend domains.
- The frontend reads its API URL from `VITE_API_BASE_URL` at **build time** — baked into the
  static bundle. If you change it, you must re-run the frontend workflow to rebuild.
- `start.sh` / local `Caddyfile` in the repo root are dev-only tooling for your Mac; the VPS has
  its own separate `/etc/caddy/Caddyfile`.
- To add a queue worker that survives reboots, set up a systemd service running
  `php artisan queue:work` in `/var/www/artisanleather/backend` — ask if you want help with this.
- To set up the Laravel scheduler (if any scheduled tasks are added later), add a cron entry:
  `* * * * * cd /var/www/artisanleather/backend && php artisan schedule:run >> /dev/null 2>&1`

- GA4 Data API and Search Console scheduled reporting authentication is documented in `backend/docs/GOOGLE_REPORTING_OAUTH.md`. Keep OAuth credentials outside `/var/www`, preserve the organization key-creation policy, and keep staging reporting and Measurement Protocol delivery disabled by default.
## Meta Conversions API

Meta CAPI is disabled by default. Configure secrets only in the server-side Laravel `.env`; never
place the access token in Git, GitHub build variables, or the Vite frontend environment.

```env
META_CAPI_ENABLED=false
META_CAPI_PURCHASE_ENABLED=false
META_PIXEL_ID=1391039476332850
META_CAPI_ACCESS_TOKEN=
META_CAPI_TEST_EVENT_CODE=
META_CAPI_TEST_SESSION_TOKEN=
META_GRAPH_API_VERSION=v27.0
```

`v27.0` is the current Graph API version verified against Meta's official versioning documentation
on 23 December 2026. Recheck the supported version before a future upgrade; never use an
unversioned CAPI endpoint.

Safe staging validation order:

1. Deploy the backend migration while `META_CAPI_ENABLED=false`.
2. Add the staging-only token and Meta Test Events code to the staging backend `.env`.
3. Generate a staging-only test-session token, store it only in the staging backend `.env`, run
   `php artisan config:cache`, and confirm the staging queue connection is operational. Never
   configure `META_CAPI_TEST_EVENT_CODE` or `META_CAPI_TEST_SESSION_TOKEN` in production.
4. Set `META_CAPI_ENABLED=true` on staging only and exercise consented PageView, ViewContent,
   AddToCart, AddToWishlist, InitiateCheckout, AddPaymentInfo, Contact, and SubmitOrder flows.
5. Confirm matching browser `eventID` and server `event_id` values in Meta Test Events, catalog
   product IDs matching database product IDs, and one processed event per ID.
6. Return staging to `META_CAPI_ENABLED=false` when testing is complete if continuous staging
   delivery is not required.

Production must keep `META_CAPI_TEST_EVENT_CODE` and `META_CAPI_TEST_SESSION_TOKEN` empty. The
application fails closed if production test configuration is present, required credentials are
missing, or the Pixel/Graph version format is invalid. These failures do not interrupt storefront,
cart, checkout, or order creation.

For a controlled staging browser session, set the matching token temporarily in that tab only:

```js
sessionStorage.setItem('al_meta_test_session', 'staging-token-entered-manually')
```

Close the tab or remove the value after validation. The token is sent only as the
`X-Meta-Test-Session` request header and is never built into frontend assets.

The queue worker processes CAPI delivery with bounded retries. Failed delivery never blocks the
storefront, cart, checkout, or order creation. Stored delivery payloads are encrypted by Laravel;
email and phone are normalized and SHA-256 hashed before storage, and failure details are redacted.

`Purchase` is protected by the separate `META_CAPI_PURCHASE_ENABLED` flag and is intentionally not
connected to the current order lifecycle. The customer order table has no verified paid/settled
state, so order submission must not be reported as revenue. Keep the flag `false` until a separately
approved confirmed-revenue signal exists for every payment method. A future Purchase integration
must provide one stable transaction ID, one stable browser/server event ID, actual confirmed value,
and ISO currency. The database enforces one Purchase record per transaction.

Delivery workers atomically claim queued or stale-processing events, retain the original event ID
and event time across retries, and require Meta to acknowledge at least one received event. Retryable
timeouts, rate limits, acknowledgement failures, and server errors use bounded queue retries;
permanent 4xx rejections are stored as failed with sanitized diagnostics. To recover one eligible
failed event after correcting its cause, use:

```bash
php artisan meta-capi:retry EVENT_DATABASE_ID
```

This command refuses sent, actively processing, queued, missing, or invalidly configured events. A
persistent production queue worker is required before CAPI can be enabled.
