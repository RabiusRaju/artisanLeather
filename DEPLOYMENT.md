# Deploying Artisan Leather to Hostinger VPS via GitHub Actions

## Server setup (already done)

### Production storefront fallback proposal (not installed)

Only after reviewing the active production server configuration, replace the
storefront SPA catch-all inside its ordered route with
`import /etc/caddy/main-storefront-fallback.caddy` (source: scripts/main-storefront-fallback.caddy).
Retain TLS, site root, compression, security headers, asset, sitemap, robots,
API and existing public crawler handlers ahead of it. Exclude legal routes
from any earlier shell fallback. Do not apply to the API/admin host.
Confirm AL_PUBLIC_UPSTREAM is unset and the API serves /route-check with
204 for existing and 404 for absent resources. Only 204 serves index.html.
Validate the entire candidate before an approved reload. Do not cache the SPA
shell separately from its User-Agent variant. Never match private URLs as bots.
Do not enable deployments while checkout without analytics consent fails.

- Confirm privately with the production operator.
- **Stack installed**: PHP 8.3 (+ extensions), MySQL, Composer, Node.js 22, Caddy
- Confirm privately with the production operator.
- **App directories**:
  - `/var/www/artisanleather/backend` — Laravel app (rsynced by CI)
  - `/var/www/artisanleather/frontend` — React static build (rsynced by CI)
- **`.env`**: created manually at `/var/www/artisanleather/backend/.env` (never touched by CI —
  `--exclude='.env'` in the rsync step keeps secrets off GitHub)
- **Caddy**: configured at `/etc/caddy/Caddyfile`, automatic HTTPS via Let's Encrypt for:
  - `artisanleatherom.com` / `www.artisanleatherom.com` → serves `frontend/` (SPA fallback to `index.html`)
  - `api.artisanleatherom.com` → serves `backend/public` via PHP-FPM
- **DNS**: A records for `@`, `www`, `api` all point to `69.62.78.34`
- Confirm privately with the production operator.
  `~/.ssh/authorized_keys`, used only by GitHub Actions (separate from your personal access —
  revocable independently)

## One production workflow
Every push to main triggers deploy-production.yml. No path filters, manual dispatch or split jobs. Superseded pushes stop before connecting. The release lock covers backend build/test, production schema check, private backup verification, the single pinned additive migration if absent, backend activation then frontend assets and index last. No broad migrations, destructive sync, worker commands or tracking activation.
See PRODUCTION-DEPLOYMENT-CHECKLIST.md before pushing. A failed release must not be bypassed by rerunning old workflow definitions. No manual frontend-only release.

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
| `HOSTINGER_SSH_HOST` | Approved production hostname |
| `HOSTINGER_SSH_PORT` | `22` |
| `HOSTINGER_SSH_USERNAME` | Restricted production login |
| `HOSTINGER_SSH_PRIVATE_KEY` | full contents of `artisan_deploy_key` (the **private** key, including `-----BEGIN/END-----` lines) |
| `HOSTINGER_KNOWN_HOSTS` | Verified OpenSSH host key entry, pinned independently; use [host]:port for nonstandard ports. |

## First push
Read PRODUCTION-DEPLOYMENT-CHECKLIST.md and PRODUCTION-ROLLBACK-PLAN.md. Verify trusted SSH identity, PHP CLI and FPM versions, storage links, server lock directory, disposable restore, approved release and rollback tests and root-owned recovery gate first. Deployment paths are fixed, not runner-selected. After approval only, a normal main push triggers one release. Inspect the matching SHA in Actions. Do not use manual legacy jobs. Verify admin, public pages, both locales and protected data without submitting a live order.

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
