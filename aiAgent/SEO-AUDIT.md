# Read-only Technical SEO and Content Audit

Read AGENTS.md and PROJECT-CONTEXT.md. The first task after installation is discovery, not implementation. Do not modify code, databases, configuration, CMS records, credentials, Git, infrastructure or deployment workflows. Do not trigger test orders, write actions, indexing requests or external analytics events.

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
