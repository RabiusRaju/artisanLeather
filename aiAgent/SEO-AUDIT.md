# Read-only Technical SEO and Content Audit

Read AGENTS.md and PROJECT-CONTEXT.md. The first task after installation is discovery, not implementation. Do not modify code, databases, configuration, CMS records, credentials, Git, infrastructure or deployment workflows. Do not trigger test orders, write actions, indexing requests or external analytics events.

## Permanent indexed-URL protection

- Treat current product, category and blog URLs/slugs as protected business assets. Do not rename, recreate, unpublish or delete them during an audit or routine correction.
- Product names, post titles, descriptions, translations and SEO metadata may be corrected only with the existing slug held character-for-character. The application protects existing non-empty slugs in admin edits, JSON imports and model saves; capture and compare the slug before and after any authorized save and treat a difference as a release blocker.
- Do not recommend or implement canonical, language URL, redirect, crawler routing, robots, sitemap coverage or hreflang changes without a separately approved indexing-change review.
- Never add `noindex` or `nofollow` to an existing public page as a routine fix. Staging must remain access-protected and non-indexable.
- Preserve existing content, internal links, metadata and structured data except for the exact correction being reviewed. Do not propose bulk title/meta replacement without page-level evidence and owner approval.
- Before an index-sensitive recommendation, compare available Search Console indexing and Google-selected canonical data with sitemap entries, normal rendered HTML and crawler/prerender output.
- Record a before baseline for representative high-value URLs containing HTTP status/redirect chain, canonical, robots meta, title and structured data. Require the same checks after staging implementation. Any unexpected URL, canonical, crawler visibility or indexability change is a release blocker.
- For an approved technical release, run `node scripts/seo-regression.mjs capture --base-url https://artisanleatherom.com --urls <search-console-export-or-url-list> --output <private-baseline.json>` before implementation, then `node scripts/seo-regression.mjs verify --base-url <staging-origin> --baseline <private-baseline.json> --allow-target-noindex true` after staging deployment. Supply staging Basic Auth through `SEO_BASIC_AUTH_USER` and `SEO_BASIC_AUTH_PASSWORD`, never command-line arguments. The runner compares normal and Googlebot status/redirects, canonical, hreflang, robots, title, structured-data types, sitemap inclusion and prerender output. Hostnames are normalized through path/query comparison; only an added staging `noindex` is treated as an intentional difference. Keep baselines private when they originate from Search Console exports.
- An approved code change is not approval to deploy, request indexing or alter production.

## 1. Inventory and import contracts

- Confirm repo architecture and environment/branch without exposing values of secrets.
- Inventory published products, categories and posts from approved read-only source/export/public catalog; separate unobservable/private data. Report duplicate names/slugs, overlapping intent, missing localized content/metadata, thin pages and orphaned pages.
- Locate actual JSON import/export code for posts/products and perform discovery in JSON-IMPORT.md; prepare schema mapping and note what cannot be verified without sanitized examples. Check draft and update/per-tab behavior.

## 2. Crawl and render

Review representative home, collection, product and blog URLs; inspect status, redirects, canonical, indexability, heading hierarchy, rendered meaningful content, images, HTML titles, meta descriptions and Open Graph. Compare normal render with crawler/prerender output where authorized; check Caddy routing and Laravel SEO output from current source. Do not assume browser-only metadata is sufficient. Verify API/localization contract, EN/AR/RTL and Bangla blog support, and canonical/alternate URL logic including ?lang=ar as implemented. Avoid canonicalizing distinct intended localized content incorrectly; report observed behavior and evidence.

## 3. Sitemap, robots and structured data

- Confirm dynamic sitemap includes only intended published, indexable canonical pages, with correct host/path and accurate metadata/lastmod where used. Ensure draft, admin, private and transactional routes are not exposed. Robots directives are not authentication; do not claim a robots block alone guarantees deindexing.
- Verify production indexing intent and staging auth/noindex separation by approved read-only checks. Do not remove staging protections or attempt bypass.
- Check rendered Product/Offer, Breadcrumb, Article/BlogPosting, Organization, FAQ and Review data when implemented. Compare with visible content including currency, availability, actual reviews and page identity; note malformed/duplicate data. Do not promise rich results. Use schema validation where available.

## 4. Content, images and performance

- Assess titles/headings, useful original information, topical relevance, links, crawl paths, product completeness, item-specific alt text, URL quality and source credibility.
- Check image weight, aspect ratio, appropriate format, dimensions and lazy-loading, especially product grids and blog hero. Check mobile UX, accessibility, performance and layout shift. Separate measured values from estimates; record test device/tool/date and limitations.
- Map blog topics to actual categories/products. Avoid keyword cannibalization, unnecessary city landing pages, duplicate copy or unsupported product claims. Record commercial/local search intent for product/category pages and informational intent for educational articles.

## 5. Analytics and prioritization

If authorized data is available, use Search Console clicks/impressions/CTR/position by query/page/country, index coverage and GA4 landing page/product engagement/conversion metrics. Note dates, source, sampling/attribution limitations and missing data. Do not invent metrics or expose personal data; do not change tracking.

Return a prioritized table:

| Area | Observed issue / evidence (file:line or URL) | Impact | Confidence | Recommendation | Owner | Validation |
| --- | --- | --- | --- | --- | --- | --- |

Group blockers (incorrect public visibility, broken pages, inaccurate claims), high-value content gaps and lower-priority enhancements. Distinguish verified findings from hypotheses and unavailable checks. Provide separate lists of content-only fixes and developer work. Propose first five article opportunities and product-page priorities. For each recommended source/code/migration change list dependencies and risks. Do not implement until authorized.
