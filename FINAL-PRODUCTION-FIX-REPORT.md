# Main release review — NO-GO
**Automatic workflow revision supersedes the manual release steps below.** Owner requested automatic validation and deployment on main push. One shared job and server lock replace both independent workflows. A successful recovery preflight, verified fresh snapshot and post-cutover integrity check are mandatory. No generic migration, content replay, worker start or Caddy command. See PRODUCTION-DEPLOYMENT-CHECKLIST.md for recovery adapter contract. No VPS recovery evidence or verified prior idempotent build has been supplied. Do not push until prerequisites and approval are complete.

Release files: retire .github/workflows/deploy-backend.yml and deploy-frontend.yml; add .github/workflows/deploy-production.yml, scripts/production-release.sh, scripts/release-guard.sh, scripts/release-check.php, scripts/test-production-release.py and scripts/test-release-guards.sh. Existing main changes below are included for the paired release. No proof of remote execution from local tests.
Local main ebed047; fetched tracking ref equal (not a new remote fetch). Existing uncommitted changes retained, including unrelated desktop metadata excluded from release. No commit, push, deployment, staging access, live DB writes, live orders, service activation or tracking changes.

Owner VPS evidence only: production MySQL, 93 products, 56 published articles, no pending deployed migrations, no checkout_attempts, CAPI and purchase disabled. One new create-only migration. No historical data updates. Owner must verify live payment settings, revision, protected disks, migration and restore evidence before approval.

Local readiness: conditional HOLD. Production: NO-GO. Server CAPI/Purchase: NO-GO. Prior workflow versions remain a risk until disabled and drained. Local workflows require manual SHA, common production lock, maintenance and matching server markers. Laravel 82/82 (403 assertions), frontend 33/33, build, changed ESLint and focused Pint passed. Both YAML documents parsed, shared lock and manual triggers checked; no actual Actions run. Diff check passed; limited key-pattern check on tracked additions clean, not a full history secret audit. Private isolated MariaDB race passed. No tracking IDs or service configuration changed. Responsive fixtures 140/140 zero overflow. No production performance claim.

## Public evidence
Fresh 320 unique URLs; zero differences vs previous inventory. 320 crawler 200s; 318 self-canonical, reciprocal EN/AR plus x-default, H1, title, description and OG. Both Returns variants serve SPA shell; Arabic lacks RTL in source. Privacy/Terms direct crawler shell lacks noindex; verify final rendered policy and protected headers before any release. 186 Product and 112 Article variants with parseable JSON-LD; not rich-result certification. All 56 blog pairs have non-empty article HTML, Arabic script in all 56 Arabic bodies, all 112 cover checks HTTP 200. All 605 unique checked media HEADs 200. No new public URLs or article edits. Public HTML cannot certify database IDs, historical dates, all stored translations, embeds or binary equality; compare protected manifests before/after. API product list and admin login 200, no private sign-in or inventory mutation. Four unknown product/blog/collections/static probes returned 200 (soft 404). Legal-only candidate does not address these; do not deploy broad fallback blindly.

320 browser navigations returned 200, only 63 passed the combined sampled DOM check; persisted locale and observed API 429s invalidate a full parity claim. Stopped clean repeat pass at throttling. Re-test at low rate with fresh storage per URL, wait for real content, compare HTML and rendered canonical/H1/metadata/hreflang/schema and check localized links. CSV priorStatus from original baseline; render columns first browser pass, not proof of indexing. No tracking scripts allowed or orders placed.

## Hold points
VPS full Caddy validation, source imports, indexable Returns and noindex legal pages, genuine 404 and error propagation, review of historical assets and inventory, exact authorized SHA, dry-run destinations, tested backup/rollback, old client cutover, and complete rate-safe browser verification required. No secrets or raw configs requested. See checklist for strict migration status handling. Keep tracking off server-side; owner verify effective flags before and after.

Editorial only: review empty inline ALT on /blog/oman-leather-goods-market-trends-growth and /blog/bangladesh-leather-footwear-export-opportunity. No database edits. No automatic changes to saved delivery claims. Proposed settings:
- homepage.seo.meta_title: Leather Wallets & Accessories in Oman | Artisan Leather
- homepage.seo.meta_description: Explore leather wallets, bags, belts and accessories from Artisan Leather, an Oman-based brand. Check individual product pages for availability and delivery details.
- homepage.seo.meta_title_ar: محافظ وإكسسوارات جلدية في عُمان | أرتيزان ليذر
- homepage.seo.meta_description_ar: اكتشف محافظ وحقائب وأحزمة وإكسسوارات جلدية من أرتيزان ليذر، علامة تجارية مقرها عُمان. راجع صفحة كل منتج لمعرفة التوفر وتفاصيل التوصيل.

## Local file inventory including inherited work
- CHECKOUT-VALIDATION-REPORT.md
- FINAL-PRODUCTION-FIX-REPORT.md
- ORDER-IDEMPOTENCY-VALIDATION.md
- PRODUCTION-DEPLOYMENT-CHECKLIST.md
- PRODUCTION-ROLLBACK-PLAN.md
- PRODUCTION-SEO-REGRESSION.csv
- RESPONSIVE-TEST-REPORT.md
- backend/config/checkout.php
- backend/database/migrations/2026_12_24_000004_create_checkout_attempts_table.php
- backend/tests/Feature/LegalCrawlerTest.php
- backend/tests/Feature/LocalCheckoutSmokeTest.php
- frontend/src/i18n/storefrontLanguage.js
- frontend/src/lib/checkoutAttempt.js
- frontend/tests/checkoutAttempt.test.mjs
- frontend/tests/storefrontLanguage.test.mjs
- scripts/check-production-migrations.sh
- scripts/legal-only.caddy
- scripts/main-storefront-fallback.caddy
- scripts/production-legal-candidate.py
- scripts/test-production-routing.py
- .github/workflows/deploy-backend.yml
- .github/workflows/deploy-frontend.yml
- CADDY-CONFIGURATION-CHANGES.md
- DEPLOYMENT.md
- backend/app/Http/Controllers/Api/OrderController.php
- backend/app/Http/Controllers/Api/PostController.php
- backend/app/Http/Controllers/PrerenderController.php
- backend/resources/views/emails/orders/confirmed.blade.php
- backend/resources/views/invoice/show.blade.php
- backend/resources/views/prerender/meta.blade.php
- backend/tests/Feature/ExampleTest.php
- frontend/public/robots.txt
- frontend/src/components/Footer.jsx
- frontend/src/components/Hero.jsx
- frontend/src/components/Navbar.jsx
- frontend/src/components/SEO.jsx
- frontend/src/i18n/index.js
- frontend/src/i18n/locales/ar.json
- frontend/src/i18n/locales/en.json
- frontend/src/index.css
- frontend/src/pages/BlogPostPage.jsx
- frontend/src/pages/CartPage.jsx
- frontend/src/pages/CheckoutPage.jsx
- frontend/src/pages/CollectionsPage.jsx
- frontend/src/pages/Home.jsx
- frontend/src/pages/OrderConfirmation.jsx
- frontend/src/pages/PrivacyPage.jsx
- frontend/src/pages/ProductPage.jsx
- frontend/src/pages/ReturnPolicyPage.jsx
- frontend/src/pages/TermsPage.jsx
- frontend/src/services/api.js
