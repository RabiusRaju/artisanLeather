# Project Context — verified against supplied documentation

Baseline: supplied root AGENTS.md, PROJECT_HANDOFF.md (reviewed 2 November 2026), and DEPLOYMENT.md text including staging rules. The repository/source, live database and current import schema were not supplied in full during pack creation. Verify against them before acting.

## Architecture and entry points

| Area | Documented contract |
| --- | --- |
| Admin/backend | Laravel 13, Filament 4, PHP ^8.3 (CI PHP 8.4), Eloquent, MySQL production, Sanctum |
| Storefront | React 19, Vite, React Router, i18next, Helmet, Tailwind |
| Public URLs | https://artisanleatherom.com, /collections, /collections/:category, /product/:slug, /blog, /blog/:slug |
| Admin/API | https://api.artisanleatherom.com/admin; API base https://api.artisanleatherom.com/api/v1 |
| Content management | Filament products and posts with review-first JSON import/export; manually uploaded media |
| Crawler visibility | React SEO/Helmet plus Laravel PrerenderController and Caddy crawler routing; dynamic sitemap and robots in routes/web.php |
| Localization | EN default; AR via ?lang=ar, Accept-Language and RTL; posts also have Bangla fields |
| Analytics | GA4 and Search Console sync; UTM and dataLayer hooks |
| Media | Laravel public disk and storage link; documented product limit up to 12 images, JPG/PNG/WebP, 5 MB each; verify current code |

## Read-first discovery map

Inspect only relevant paths from the repository root; use rg/rg --files, not secrets or customer dumps. Names below are path hints, not a guarantee of exact filenames.

- `backend/app/Filament/`: product/post resources, forms, JSON import/export actions, validation, tab selection, draft/saving behaviour.
- `backend/app/Models/`, `backend/database/migrations/`: actual fields, casts, relationships, unique constraints, status and availability.
- `backend/app/Http/Controllers/`, `backend/routes/api.php`, `backend/routes/web.php`: localized responses, public visibility, PrerenderController, sitemap and robots.
- `frontend/src/pages/`, `frontend/src/components/`, `frontend/src/hooks/`, `frontend/src/services/api.js`, `frontend/src/i18n/`: actual route output, localized content, CTA logic, SEO metadata and links.
- Existing exports/examples, approved supplier evidence, actual catalog, Search Console reports and relevant tests: establish current data and contract.
- Deployment/staging: `DEPLOYMENT.md` and `.github/workflows/` only when relevant to scope.

For content-only tasks, do not touch these source files. If field support is missing, report it as a developer task rather than creating fields, migrations, fallback copy or new admin functionality.

## Business-domain contracts

Products have category, optional brand/collection, images, colours, bullet details, specifications, FAQs, reviews, stock, tags/videos where supported. Preserve editable auto-generated SKU suffix and display/gallery ordering. Actual stock and availability determine the CTA (Add to Cart, Pre-order, Sold Out, Enquire); never simulate CTA state through description or arbitrary JSON flags. Posts have English, Arabic and Bangla fields; verify actual visibility and localized SEO. Empty admin content remains hidden where practical. Public content remains admin-managed.

JSON import can update all or selected product tabs. Never assume omission equals preservation; verify null/empty array behaviour and action defaults. Images are edited separately. See JSON-IMPORT.md.

## Environment boundaries

- Local: use designated local DB; verify environment without printing secrets. Backend Artisan/Composer commands from backend/; storefront npm from frontend/.
- Staging: documented `dev` deployments, staging.artisanleatherom.com and api-staging.artisanleatherom.com; dedicated staging database, log mailer, sync queue, separate sessions, basic auth and noindex/nofollow/noarchive. No reuse of production DB/mail/payment/analytics credentials. Do not push dev just to preview content; it may deploy.
- Production: `main` changes under watched folders may deploy automatically. No pushes, manual workflow dispatches, SSH operations, cache resets, scheduler/queue changes, database writes or deployment for routine draft creation.

Any approved technical change follows root development rules and checks across admin/model/API/frontend/localization/crawler output. Do not change Caddy, deployment, payment, HR/finance or unrelated functionality for a content request.
