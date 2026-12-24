# Phase 1 — local review, main 3b5bcc2

Staging NO-GO for release validation until authenticated routing is reviewed;
production NO-GO. No server or production data changes. No Search Console verification.

SEO-306-URL-REGRESSION.csv records 306 distinct live sitemap locations
(93 products, 49 articles, 11 other paths in two languages). Staging columns
are deliberately NOT RUN. Public Googlebot-UA HTML, not Google-selected
canonicals: 98/98 article responses had one H1, unique titles and descriptions,
self-canonicals, EN/AR/default links and Article type. Only one contained
an image with nonempty alt. Quoted same-site links outside the sitemap
were privacy and terms; this does not prove link availability. Two H1→H3
cases: English hardware guide and Arabic wallet FAQ. Further hierarchy,
external links, image quality and editorial checks remain open.

- backend/routes/web.php and scripts/phase1.caddy: browser existence checks and proposed edge rules. Blog valid/missing tested; live server integration untested.
- backend/app/Http/Controllers/PrerenderController.php and backend/resources/views/prerender/meta.blade.php: localized article covers and collection guidance/links. Article rendering tested; full category parity pending.
- frontend/src/pages/Home.jsx uses public social settings; live Facebook 61589675787875, Instagram artisanleatherom and WhatsApp +968 77057472 matched. Live English homepage title already matches the target.
- frontend/src/pages/CollectionsPage.jsx distinguishes preorder and unavailable items before default sorting and displays availability. Confirm API and stock labels on devices.
- backend/database/migrations/2026_12_24_000002_fill_missing_arabic_post_metadata.php now checks publication time and Arabic characters and avoids destructive rollback. Check applied status before release; never rerun on an already migrated database. All three migrations exercised on SQLite fixtures, not production copies. 000001 adds nullable fields; 000003 updates matching settings and writes category fields by slug. Review before execution.
- backend/tests/Feature/PrerenderBlogSeoTest.php and PhaseOneMigrationTest.php cover checks and migration fixtures. Focused SEO 8 passed plus category test. Full backend 68/69 (existing ExampleTest expects 200 instead of 302); frontend 29 passed, build and changed JSX lint passed. Global lint existing SharedProductsPage unused index and five warnings. Caddy snippet validated only.

Pending: authenticated staging comparison, real browser/mobile checks, edge status validation, profile ownership confirmation, tracking runtime and cache validation. No January imports. No ranking guarantee.
