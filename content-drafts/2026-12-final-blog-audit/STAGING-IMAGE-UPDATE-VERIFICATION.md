# Staging Featured-Image Update Verification

Prepared: 16 December 2026

## Result

The eight approved WebP files from `Artisan Leather Blog Images V2/Website WebP` were uploaded to the isolated staging public disk and assigned to posts `52`, `53`, `54`, `74`, `75`, `76`, `77`, and `78`.

- Environment: staging
- Database: `artisan_leather_staging`
- Products after update: **93**
- Posts after update: **49**
- Updated posts: **8**
- Published target posts: **0**
- Duplicate records created: **0**
- Production, migrations, Git, and deployment changes: **none**

## Safety and Integrity

- The secure SSH tunnel and restricted staging-only database user were verified before execution.
- Production database access was denied by the staging verifier.
- Staging `public/storage` resolves to `/var/www/artisanleather-staging/backend/storage/app/public`, not production storage.
- A pre-update backup is stored at `backups/staging-posts-before-image-update-20261216-222508.json`.
- A post-update export is stored at `backups/staging-posts-after-image-update-20261216.json`.
- A field-by-field comparison found no changes outside `featured_image`, `featured_image_alt`, and `updated_at`.
- Every existing ID, slug, URL, title, article body, SEO field, publication field, and publication date was preserved.
- Activity logging was disabled for this narrowly scoped maintenance update so no unrelated activity records were created.

## Image Verification

All files are valid `1600 × 900` WebP images. Local and staging SHA-256 checksums match exactly. Each public staging URL returns HTTP `200`, content type `image/webp`, and the expected byte size.

| Post | Filename | Size | Staging image URL | URL | Preview |
|---:|---|---:|---|---|---|
| 52 | `01-leather-care-oman-heat-humidity.webp` | 101,884 B | `https://api-staging.artisanleatherom.com/storage/blog/covers/01-leather-care-oman-heat-humidity.webp` | 200 | PASS |
| 53 | `02-what-is-leather-patina.webp` | 207,470 B | `https://api-staging.artisanleatherom.com/storage/blog/covers/02-what-is-leather-patina.webp` | 200 | PASS |
| 54 | `03-best-leather-gifts-for-men-oman.webp` | 272,906 B | `https://api-staging.artisanleatherom.com/storage/blog/covers/03-best-leather-gifts-for-men-oman.webp` | 200 | PASS |
| 74 | `04-best-leather-duffel-bags-men-oman.webp` | 344,550 B | `https://api-staging.artisanleatherom.com/storage/blog/covers/04-best-leather-duffel-bags-men-oman.webp` | 200 | PASS |
| 75 | `05-buffalo-leather-vs-cowhide.webp` | 518,844 B | `https://api-staging.artisanleatherom.com/storage/blog/covers/05-buffalo-leather-vs-cowhide.webp` | 200 | PASS |
| 76 | `06-leather-travel-bag-sizes.webp` | 258,032 B | `https://api-staging.artisanleatherom.com/storage/blog/covers/06-leather-travel-bag-sizes.webp` | 200 | PASS |
| 77 | `07-leather-weekender-bag-short-trips.webp` | 337,568 B | `https://api-staging.artisanleatherom.com/storage/blog/covers/07-leather-weekender-bag-short-trips.webp` | 200 | PASS |
| 78 | `08-leather-gym-bags.webp` | 262,048 B | `https://api-staging.artisanleatherom.com/storage/blog/covers/08-leather-gym-bags.webp` | 200 | PASS |

## Responsive Preview Review

- The listing cards and article hero use a `16:9` container.
- Both components render featured images with `object-contain`.
- The uploaded files are natively `16:9`, so desktop and mobile containers introduce no crop or aspect-ratio distortion.
- The package contact sheet and individual files were visually reviewed; framing remains complete and suitable for the current dark editorial layout.
- The posts are intentionally unpublished, so no public article URL was made visible solely for preview testing.

## Stored ALT Text

The current post schema has one field, `featured_image_alt`, and the public API returns that same value for every locale. It does not have separate Arabic or Bangla featured-image ALT fields.

The approved English ALT text was stored for every post. Post 53 was shortened to 122 characters to fit the existing 125-character field while preserving its meaning. The approved Arabic and Bangla alternatives remain in the supplied `IMAGE-DETAILS.md` and must be retained for a future separately approved localization implementation.

## Caption and Disclosure Status

The current Post model, Filament form, API, and storefront do not provide a featured-image caption or localized disclosure field. Article bodies were explicitly preserved, so captions were not injected into content.

- Images 01–03 are catalogue-photo editorial layouts. Their approved catalogue captions and provenance notes remain in `IMAGE-DETAILS.md`.
- Images 04–08 are AI-generated editorial illustrations. Their ALT text does not claim that they are actual Artisan Leather inventory, but the requested visible disclosure cannot be rendered by the current schema.
- Publishing remains blocked until the owner either approves a supported disclosure implementation or explicitly approves another visible placement that does not alter indexed content unexpectedly.

## Publication Status

All eight posts remain unpublished:

- `is_published = false`
- `published_at = null`

No publication or production action is authorized by this update.

