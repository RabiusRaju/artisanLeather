# Final Staging Blog Publishing-Readiness Review

Date: 2026-12-16  
Environment: `artisan_leather_staging` (read-only verification)  
Target posts: 52, 53, 54, 74, 75, 76, 77, 78

## Decision

**NO-GO for publishing.** The article content and images generally render well, but publishing is blocked by the status inconsistency on posts 77 and 78, pending replacement images for posts 74 and 78, unsupported localized image metadata/disclosures, missing storefront Bangla language selection, and mobile overflow in posts 76 and 77.

No post, slug, publication setting, production record, migration, branch, or deployment configuration was changed during this review.

## Verification Scope

- Verified the SSH tunnel, restricted staging credentials, database identity, and production-database denial.
- Confirmed staging counts: **93 products / 49 posts**.
- Loaded the eight staging records through Eloquent for read-only verification.
- Rendered the current React blog page at desktop (`1440px`), tablet (`834px`), and mobile (`390px`) using the exact staging record content and uploaded image bytes.
- Ran 72 responsive checks: 8 posts × 3 languages × 3 viewports.
- Captured English desktop and mobile screenshots for all eight posts, plus Arabic and Bangla mobile evidence for post 52.
- Confirmed all eight staging image URLs return HTTP 200.
- Confirmed every referenced internal Product and Post slug exists in staging.

Because these records are unpublished, the public staging API and prerender routes correctly do not expose them. Responsive review therefore used the current frontend code with read-only staging record exports; it did not publish or mutate the records.

## Per-Post Result

| ID | Slug | Layout/content | Image | Links | Publishing readiness |
|---:|---|---|---|---|---|
| 52 | `leather-care-oman-heat-humidity-parked-cars` | Pass on all viewports; Arabic RTL pass | 1600×900, URL 200 | 4 internal links valid | Blocked by shared localized-image/SEO limitations |
| 53 | `what-is-leather-patina-which-leathers-develop-it` | Pass on all viewports; Arabic RTL pass | 1600×900, URL 200 | 5 English destinations valid | Blocked by shared localized-image/SEO limitations |
| 54 | `best-leather-gifts-for-men-oman` | Pass on all viewports; Arabic RTL pass | 1600×900, URL 200 | 10 English destinations valid | Blocked by shared localized-image/SEO limitations |
| 74 | `best-leather-duffel-bags-men-oman` | Pass on all viewports; Arabic RTL pass | URL 200, **replacement pending** | 8 English destinations valid | **Blocked: replacement image required** |
| 75 | `buffalo-leather-vs-cowhide` | Pass on all viewports; Arabic RTL pass | 1600×900, URL 200; AI disclosure unsupported | 7 internal links valid | Blocked by disclosure/localized metadata |
| 76 | `leather-travel-bag-sizes-day-bag-weekender-duffel` | Desktop/tablet pass; **mobile width expands to 408px** in EN/BN | 1600×900, URL 200; AI disclosure unsupported | 6 internal links valid | **Blocked: mobile metadata overflow** |
| 77 | `leather-weekender-bag-short-trips` | Desktop/tablet pass; **mobile width expands to 392px** in EN/BN | 1600×900, URL 200; AI disclosure unsupported | 4 internal links valid | **Blocked: status inconsistency and mobile overflow** |
| 78 | `leather-gym-bags-style-functionality-durability` | Pass on all viewports; Arabic RTL pass | URL 200, **replacement pending** | 3 internal links valid | **Blocked: replacement image and status inconsistency** |

## Responsive and Visual Findings

### Passed

- All eight hero images preserve their 16:9 ratio and use `object-contain`; no image is cropped.
- No hero image load failure occurred in 72 checks.
- Every page has exactly one H1.
- Typography, heading hierarchy, article width, paragraph spacing, lists, link contrast, and overall black/gold presentation are consistent on desktop and mobile.
- Arabic pages set `lang="ar"` and `dir="rtl"`; content, navigation direction, headings, paragraphs, and footer align RTL.
- No horizontal overflow was found on desktop or tablet.

### Mobile overflow

Posts 76 and 77 overflow because the hero metadata row and its tag container use non-wrapping flex layouts. The offending classes are:

- metadata row: `flex items-center gap-4 ...`
- tag row: `flex gap-2`

The smallest later fix is to add wrapping/min-width protection to these existing containers (for example `flex-wrap`, `min-w-0`, and safe tag wrapping), without redesigning the hero.

## Language Findings

- English content renders correctly.
- Arabic content renders correctly in RTL.
- Bangla record content is complete and can render in the article template when supplied directly.
- The public frontend currently supports only English and Arabic (`supportedLngs: ['en', 'ar']`). `?lang=bn` falls back to English UI state (`lang="en"`, LTR), so Bangla is not currently a selectable/supported storefront locale.
- Tags remain English in Arabic and Bangla because tags have no localized fields.
- Heading counts differ in posts 52 and 53 between English and translations. This is not a layout failure, but a final human translation review should confirm intentional structural equivalence.

## Publication-State Finding

Read-only staging data shows:

- Posts 52, 53, 54, 74, 75, 76: `is_published = false`, `published_at = null`.
- Posts 77 and 78: `is_published = true`, `published_at = null`.

Laravel's public `published()` scope requires both `is_published = true` and a non-null date not later than now, so **all eight currently remain excluded from the public API/feed and sitemap**. Nevertheless, posts 77 and 78 do not satisfy the intended draft-state contract and must be explicitly normalized to `is_published = false` before publishing review, after owner approval.

## SEO Findings

### Passed

- Every post has localized SEO title and description data in English, Arabic, and Bangla.
- Rendered descriptions are present and within 94–141 characters.
- SPA canonical paths preserve each existing slug exactly.
- No slug or URL changed.

### Blockers/limitations

- The frontend emits no `hreflang` links.
- The SPA canonical is language-neutral (`/blog/{slug}`), while the existing prerender implementation constructs language-query canonicals. This existing inconsistency was not changed and requires a separately approved index-protection decision before publication.
- The prerender template hardcodes `<html lang="en">` and `og:locale=en_OM`, even for localized content.
- The storefront also hardcodes `og:locale=en_OM`.
- Rendered titles include the automatically appended brand suffix. Several become longer than the commonly preferred display length (up to 70 characters), despite the stored titles themselves being concise.
- Since posts are unpublished, their live staging canonical, hreflang, and prerender output cannot be validated through public URLs without changing publication state.

## Image ALT and AI Disclosure Support

### Current capability

- The schema has only one field: `featured_image_alt`.
- The admin exposes only that single ALT field.
- The API returns the same ALT for every locale.
- The frontend renders that same ALT for English, Arabic, and Bangla.
- There is no featured-image caption or AI/editorial disclosure field in the schema, admin, API, or article UI.

Therefore localized ALT text and the required AI-generated editorial illustration disclosure **cannot be represented correctly with the existing schema/UI**.

### Smallest durable proposal (not implemented)

After separate migration approval, add only:

- `featured_image_alt_ar`
- `featured_image_alt_bn`
- `featured_image_caption`
- `featured_image_caption_ar`
- `featured_image_caption_bn`
- `featured_image_is_ai` (boolean)

Then update the Post model, Filament form/import/export validation, API localization, and the existing hero figure to render a localized `<figcaption>`. The boolean permits an explicit localized “AI-generated editorial illustration” label for images 04–08 without representing them as inventory photography. Embedding disclosures manually in article HTML would not solve localized ALT and would be less maintainable.

## Internal Links

- All referenced Product slugs exist in staging.
- All referenced Blog slugs exist in staging.
- Collection paths use the existing public collection routes.
- No broken internal Product/Post destination was found.

## Additional Content Warning

The rendered global footer still displays “Made in Oman” and “Delivered across the GCC.” These statements conflict with the approved business-information rules unless independently verified. This review did not alter global settings/content, but the wording should be resolved before the articles are published because it appears on every article page.

## Screenshots

Primary evidence is stored in:

`content-drafts/2026-12-final-blog-audit/screenshots/`

- 8 English desktop screenshots (`1440px` wide)
- 8 English mobile screenshots (requested `390px`; posts 76/77 visibly expose the overflow width)
- 1 Arabic RTL mobile screenshot for post 52
- 1 Bangla-content mobile screenshot for post 52

Machine-readable results:

`content-drafts/2026-12-final-blog-audit/STAGING-BLOG-PREVIEW-RESULTS.json`

## Required Before Publishing

1. Replace featured images for posts 74 and 78.
2. Obtain approval to normalize posts 77 and 78 to `is_published = false` while they remain drafts.
3. Fix the post 76/77 mobile hero metadata wrapping.
4. Decide and approve localized ALT/caption/AI-disclosure storage and rendering.
5. Complete final human Arabic and Bangla review.
6. Decide whether Bangla will be officially supported in storefront language routing/UI; do not advertise Bangla pages until it is.
7. Resolve or explicitly accept the existing canonical/hreflang/prerender locale limitations under the SEO index-protection process.
8. Correct or verify the global footer origin/delivery claims.
9. Repeat staging preview, crawler metadata, public feed, and sitemap checks before publication.

