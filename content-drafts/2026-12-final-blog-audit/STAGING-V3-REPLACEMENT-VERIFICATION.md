# Staging V3 Featured Image Replacement Verification

Date: 2026-12-16  
Environment: staging only  
Database: `artisan_leather_staging`

## Result

The V3 featured images for post IDs 74 and 78 were uploaded and assigned successfully. No production system, deployment configuration, slug, URL, article body, or SEO metadata was changed.

## Source Package Validation

Package: `Artisan-Leather-Blog-Images-V3-Replacements.zip`

| Post | File | Dimensions | Size | SHA-256 |
| --- | --- | ---: | ---: | --- |
| 74 | `04-best-leather-duffel-bags-men-oman.webp` | 1600 × 900 | 384,306 bytes | `6f637c46e1c99079b43cb781b7a06cb9153fdb21074ffedf19342d8466f0931c` |
| 78 | `08-leather-gym-bags.webp` | 1600 × 900 | 315,820 bytes | `25df6e62eb9b6d9068fb02cfd487867ace3dbccff078806d7c802c011b000276` |

Both files were verified as valid WebP images.

## Backup Evidence

- Database before-update snapshot: `backups/staging-posts-before-v3-replacements-20261216.json`
- Database after-update snapshot: `backups/staging-posts-after-v3-replacements-20261216.json`
- Previous server files: `/var/www/artisanleather-staging/backend/storage/app/public/blog/covers/archive/v2-replaced-20261216/`
- Previous post 74 image SHA-256: `9968ee84dd1ffed6efb802b9e9ac59eb83a8aa0a03c5189e0b48c6130f19c8fb`
- Previous post 78 image SHA-256: `cd26ae98129962629040e92e325c7c90cb5c75cf4d5b177f028a5973f9206144`

## Staging Updates

### Post 74

- Slug preserved: `best-leather-duffel-bags-men-oman`
- New image path: `blog/covers/v3-20261216/04-best-leather-duffel-bags-men-oman.webp`
- ALT: `Two brown leather duffel bags in a warm stone lounge with palms and mountains in the background.`
- Public asset URL: `https://api-staging.artisanleatherom.com/storage/blog/covers/v3-20261216/04-best-leather-duffel-bags-men-oman.webp`

### Post 78

- Slug preserved: `leather-gym-bags-style-functionality-durability`
- New image path: `blog/covers/v3-20261216/08-leather-gym-bags.webp`
- ALT: `Dark brown leather gym bag on a wooden bench beside a folded towel and metal water bottle.`
- Public asset URL: `https://api-staging.artisanleatherom.com/storage/blog/covers/v3-20261216/08-leather-gym-bags.webp`

Both public assets returned HTTP 200 with `image/webp`, the expected dimensions, byte sizes, and source hashes.

## Data Integrity

- Product count remained 93.
- Post count remained 49.
- Posts 52, 53, 54, 75, 76, and 77 were byte-for-byte unchanged in the compared database fields.
- Posts 74 and 78 changed only `featured_image`, `featured_image_alt`, and `updated_at`.
- No slug, title, translation, body, URL, SEO metadata, publication date, or unrelated record changed.
- The public published-post scope still returns none of these eight draft posts.

Publication flag note: posts 77 and 78 retain their pre-existing `is_published=true` with `published_at=null` state because the replacement instructions required publication flags to remain unchanged. They remain excluded from the public feed/API/sitemap by the existing publication scope. Normalizing those flags requires separate approval.

## Responsive Preview Verification

Posts 74 and 78 were rendered with the current storefront at:

- Desktop: 1440 px
- Tablet: 834 px
- Mobile: 390 px

Results:

- Images loaded completely at the correct 16:9 ratio.
- Natural dimensions were 1600 × 900.
- Desktop render was 800 × 450.
- Mobile render was 342 × 192.
- `object-fit: contain` preserved the full editorial composition.
- Correct ALT text was rendered.
- One H1 and the existing article heading hierarchy were preserved.
- No browser console errors occurred.
- No mobile horizontal overflow occurred.
- A pre-existing tablet navigation icon extends slightly beyond the measured viewport; it is unrelated to either featured image and was not changed.

Evidence:

- `STAGING-V3-REPLACEMENT-PREVIEW-RESULTS.json`
- `screenshots/74-best-leather-duffel-bags-men-oman-desktop.jpg`
- `screenshots/74-best-leather-duffel-bags-men-oman-mobile.jpg`
- `screenshots/78-leather-gym-bags-style-functionality-durability-desktop.jpg`
- `screenshots/78-leather-gym-bags-style-functionality-durability-mobile.jpg`

## Schema Limitation

The existing post schema supports one `featured_image_alt` value only. It does not currently provide localized Arabic/Bangla featured-image ALT fields or a dedicated AI-editorial disclosure caption. The English ALT was updated from the approved package. The package's Arabic/Bangla ALT and disclosure text were not inserted into unrelated content fields. No schema or UI change was authorized.

## Rollback

To roll back only these two replacements:

1. Restore post 74 image path to `blog/covers/04-best-leather-duffel-bags-men-oman.webp` and ALT to `Two brown leather duffel bags in a warm stone hotel-lobby-style setting.`
2. Restore post 78 image path to `blog/covers/08-leather-gym-bags.webp` and ALT to `Dark brown leather gym bag on a wooden bench beside a towel, shoes and water bottle.`
3. Restore the archived V2 files from `blog/covers/archive/v2-replaced-20261216/` if the original paths no longer exist.
4. Compare the records against `backups/staging-posts-before-v3-replacements-20261216.json`.

## Final Status

**V3 replacement verification: PASS.**

The two corrected images are ready for owner review on staging. All eight posts remain unpublished through the current public publication scope. No production, Git, migration, commit, push, merge, or deployment action was performed.
