# AGENTS.md

## Project Identity

This repository is **Artisan Leather**, a premium leather goods commerce and business administration platform based in Muscat, Oman.

Read `PROJECT_HANDOFF.md` before substantial work and `DEPLOYMENT.md` before release or infrastructure changes.

## Repository Boundaries

- `backend/`: Laravel 13 API, Filament 4 admin, database, queues, schedules, prerender, sitemap, and robots.
- `frontend/`: React 19/Vite storefront.
- `.github/workflows/`: independent frontend/backend production deployments.
- Run backend Composer/Artisan commands from `backend/`, not the repository root.
- Run storefront npm commands from `frontend/`.

## Working Rules

- Preserve existing user changes and keep edits narrowly scoped to the request.
- Do not commit, push, create branches, modify production, or run seeders unless explicitly requested.
- Never add secrets, credentials, private keys, customer data, database dumps, or production `.env` files.
- Use `apply_patch` for manual edits.
- Prefer `rg`/`rg --files` for discovery.
- Follow existing Laravel, Filament, React, and Tailwind patterns before introducing abstractions.
- Do not add dependencies unless the task clearly requires them.
- Do not modify an already-applied migration; create a new migration.
- Do not fix unrelated bugs or reformat unrelated files.

## Product and Content Contract

- Public content is admin-managed. If a field is empty, hide the related UI when practical; do not introduce English hard-coded fallback copy without approval.
- English is default; Arabic requires localized fields and RTL-safe presentation.
- Blog posts additionally contain Bangla fields. Do not assume Bangla is supported across every storefront module.
- For new localized fields, update migration, model, Filament form, API output, frontend rendering, validation, and SEO/prerender consumers.
- Product relationships include images, colors, details, specifications, FAQs, reviews, stock, category, and optional brand.
- Product/post JSON import must remain review-first. Images stay manually uploaded unless specifically redesigned.
- Preserve editable automatic ordering/SKU behavior in admin repeaters and product forms.

## Design Contract

- Maintain the established premium black/espresso and antique-gold identity.
- Preserve serif display typography, restrained motion, generous spacing, and minimalist composition.
- Use subtle corner radii only; avoid large casual rounded cards unless explicitly approved.
- Collection grids use three columns on desktop. Product images use `object-contain` where the full item must remain visible.
- Avoid bright marketplace styling, intrusive banners, excessive badges, and crowded controls.
- Do not redesign unrelated sections while implementing a focused request.
- Ensure desktop, tablet, mobile, English, and Arabic layouts remain usable.

## Backend Contract

- Public API routes belong under `/api/v1` in `backend/routes/api.php`.
- Preserve throttling on public write/auth/tracking endpoints.
- Protected customer operations use `auth:sanctum`.
- Keep validation in controllers/form requests and authorization explicit.
- Use Eloquent relationships and casts consistently with existing models.
- Settings should use `Setting::get`, `Setting::set`, or established settings pages so cache invalidation is preserved.
- Uploaded public files use the Laravel public disk and must continue working through `storage:link`.
- If a change affects crawler-visible content, update `PrerenderController`, sitemap/robots behavior, metadata, and structured data as applicable.

## Frontend Contract

- Keep API calls centralized in `frontend/src/services/api.js` and domain hooks.
- Keep route-level composition in `frontend/src/pages/`; reusable sections belong in `components/`.
- Preserve top-level providers and localStorage keys unless a migration strategy is included.
- Use the existing i18next language flow and `Accept-Language` header.
- Preserve accessible names, keyboard behavior, heading hierarchy, alt text, contrast, focus visibility, and reduced layout shift.
- Lazy-load non-home route pages and below-the-fold media where appropriate.
- Do not expose private/admin fields in public API responses.

## Database and Deployment Safety

- Before adding a migration, inspect the current table and migration history.
- Never drop or recreate a production table to resolve a migration mismatch without explicit approval and a recovery plan.
- Do not run `php artisan db:seed` in production by default.
- Backend deployment automatically runs `php artisan migrate --force`; code must be backward-aware during rollout where practical.
- Frontend API URL is embedded at build time through `VITE_API_BASE_URL`.
- Queue workers are required for queued order email; scheduler is required for analytics and news jobs.
- Do not change Caddy/prerender assumptions without updating deployment documentation.

## Validation Expectations

Start with checks closest to the changed code, then broaden when risk warrants it.

Backend:

```bash
cd backend
php -l path/to/changed-file.php
php artisan test
./vendor/bin/pint --test
```

Frontend:

```bash
cd frontend
npm run lint
npm run build
```

Current meaningful automated coverage is limited. For customer-facing behavior, perform focused manual checks and state exactly what was and was not verified.

For schema/API/frontend changes, verify:

- create and edit admin flows;
- English and Arabic output;
- API response shape;
- storefront desktop/mobile rendering;
- prerender/SEO output when relevant;
- production migration requirements.

## Completion Report

At handoff, state:

- what changed and why;
- clickable file references with line numbers;
- migrations or environment changes required;
- commands/tests run and their results;
- anything not verified or any remaining production risk.




## Artisan Leather Content and SEO Workflow

For article creation, Leather Journal research, product listing content, translation, content planning, SEO auditing, and marketing copy, also read `aiAgent/AGENTS.md` and `aiAgent/PROJECT-CONTEXT.md`, then the relevant specialist workflow:

- `aiAgent/BLOG-AGENT.md` for blog posts.
- `aiAgent/PRODUCT-AGENT.md` and `aiAgent/PRODUCT-INPUT.md` for product listings.
- `aiAgent/JSON-IMPORT.md` whenever generating or preparing product/post imports.
- `aiAgent/SEO-AUDIT.md` for SEO investigation.
- `aiAgent/CONTENT-PLAN.md` for editorial planning.
- `aiAgent/QUALITY-GATE.md` before handing off any content/import package.
- `aiAgent/SUPPLIER-REFERENCES.md` for supplier discovery and item-specific sourcing verification.
- `aiAgent/DESIGN-REFERENCES.md` for original design and presentation research without copying.
- `aiAgent/IMAGE-ASSET-GUIDELINES.md` before proposing, editing, or using product, blog, or campaign imagery.

The existing root development, privacy, database, Git, staging and deployment rules remain in force. The content workflow supplements them, not overrides them. Read `PROJECT_HANDOFF.md` before substantial work and `DEPLOYMENT.md` before release/infrastructure changes. If the current implementation differs from the documentation, inspect the source, report the discrepancy, and ask for clarification if the difference affects safety or output.

Content-only tasks must use the existing Filament product/post JSON export/import workflow where suitable, rather than modifications to application code or direct database writes. Generate reviewable drafts by default. Verify the actual payload schema from the importer/exporter; never guess it. Images remain manually uploaded. Do not import, publish, change stock/prices, commit, push, deploy or modify production without explicit approval for that specific action/environment. Audit tasks are read-only.

### Existing SEO and Google Index Protection

- Preserve all existing public product, category and blog URLs and slugs. Do not delete, unpublish or recreate indexed records as part of SEO or content work.
- Treat an existing record's slug as immutable unless the owner separately approves an indexed-URL migration and redirect plan. Changing a product name, post title, description, translation or SEO metadata must not change its saved slug. Record the current slug before editing and verify it is identical before save and after any JSON import.
- Product and Post creation generates a unique normalized slug. Existing non-empty slugs are protected by the admin form, JSON importer and model save guard; a different incoming slug must be rejected. Still compare the saved slug before and after any authorized content update, and treat any unexpected difference as a release blocker.
- Do not change canonical URLs, language URL structures, redirects, crawler routing, robots directives, sitemap coverage or hreflang without separate explicit approval.
- Never introduce `noindex` or `nofollow` on an existing public page without separate explicit approval.
- Preserve page content, internal links, SEO metadata and structured data outside the specifically approved correction. Never perform bulk title or meta-description replacement by default.
- Before any index-sensitive implementation, review available Google Search Console indexing and Google-selected canonical evidence alongside the sitemap, rendered HTML and prerender output.
- Capture a before-and-after baseline for representative important URLs: HTTP status, redirect target, canonical, meta robots, title and structured data. Treat any unexpected URL, canonical, visibility or indexability difference as a release blocker.
- Use `node scripts/seo-regression.mjs` for approved read-only baseline capture and staging comparison. Include the Search Console indexed-URL export when available; the repository's historical URL list is not a complete inventory of all indexed pages.
- Keep staging access-protected and non-indexable. Do not weaken staging authentication or indexing safeguards.
- Deployment always requires explicit owner approval, even after local or staging validation succeeds.

### Controlled staging content imports

- Direct content imports are staging-only and must follow `aiAgent/STAGING-DATABASE.md`.
- Use `backend/bin/artisan-staging-content`; never invoke the importer with production credentials or a public MySQL endpoint.
- Dry-run is mandatory first and is the default. `--execute` requires separate owner approval for the exact files and staging operation.
- New posts remain unpublished and new products remain inactive. Images, stock, publication dates, and operational statuses remain manual.
- Existing updates require `--record-id`; partial imports preserve omitted fields, existing status, and the exact saved slug.
- Never use the controlled importer to run migrations, seeders, bulk deletion, publication, or production writes.

### Local-to-Staging Content Database Access

- Read `aiAgent/STAGING-DATABASE.md` before any local-to-staging database operation.
- Access staging MySQL only through the SSH tunnel at `127.0.0.1:13306`; never expose or connect directly to public port `3306`.
- Use only the dedicated staging content user, restricted to `SELECT`, `INSERT`, `UPDATE`, and `DELETE` on `artisan_leather_staging`.
- The local staging credential file is `backend/.env.staging.local`. It must remain git-ignored, permission `600`, and must never be printed, copied into reports, or committed.
- Every workflow must positively verify `APP_ENV=staging`, `DB_DATABASE=artisan_leather_staging`, the tunnel endpoint, and denied production-schema access before any write.
- Begin with `backend/bin/verify-staging-db`. Dry-run validation and separate owner approval are required before content insertion or modification.
- Local-to-staging database access does not replace deployed staging application, admin, API, crawler, or storefront testing.
- Production database access is prohibited for this workflow. Never reuse production application credentials, run migrations/seeders, or use raw SQL/query-builder content updates.
