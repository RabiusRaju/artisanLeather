# Staging Post-Update Verification Report

Prepared: 16 December 2026

## Outcome

**PASS — the eight approved staging records were updated successfully.**

- Target database: `artisan_leather_staging`
- Products after update: **93**
- Posts after update: **49**
- Updates: **8**
- Inserts: **0**
- Deletes: **0**
- Published target posts: **0**
- Target posts with featured images: **0**
- Migrations, commits, pushes, deployments, and production changes: **none**

## Pre-Execution Safety Checks

- The SSH tunnel connected successfully.
- The database identity was positively verified as `artisan_leather_staging`.
- The restricted content user had only staging-scoped `SELECT`, `INSERT`, `UPDATE`, and `DELETE` privileges.
- Access to the production database was denied.
- The pre-execution baseline was **93 products and 49 posts**.
- All target records were unpublished, had `published_at = null`, and had no featured image.

## Backup

The eight original staging records were exported before execution:

`backups/staging-posts-before-execute-20261216-215446.json`

The post-update records were exported for comparison:

`backups/staging-posts-after-execute-20261216.json`

## Updated Records

| ID | Title | Preserved slug | Admin edit URL |
|---:|---|---|---|
| 52 | Leather Care in Oman: Heat, Humidity and Parked Cars | `leather-care-oman-heat-humidity-parked-cars` | `https://api-staging.artisanleatherom.com/admin/posts/52/edit` |
| 53 | What Is Leather Patina and Which Leathers Develop It? | `what-is-leather-patina-which-leathers-develop-it` | `https://api-staging.artisanleatherom.com/admin/posts/53/edit` |
| 54 | Leather Gift Ideas for Men in Oman: A Practical Guide | `best-leather-gifts-for-men-oman` | `https://api-staging.artisanleatherom.com/admin/posts/54/edit` |
| 74 | Leather Duffel Bags for Men in Oman: How to Compare | `best-leather-duffel-bags-men-oman` | `https://api-staging.artisanleatherom.com/admin/posts/74/edit` |
| 75 | Buffalo Leather vs Cowhide Leather: Which Is Better? | `buffalo-leather-vs-cowhide` | `https://api-staging.artisanleatherom.com/admin/posts/75/edit` |
| 76 | Leather Travel Bag Sizes Explained: Choose by Trip Length | `leather-travel-bag-sizes-day-bag-weekender-duffel` | `https://api-staging.artisanleatherom.com/admin/posts/76/edit` |
| 77 | Leather Weekender Bags for Road Trips and Short Stays | `leather-weekender-bag-short-trips` | `https://api-staging.artisanleatherom.com/admin/posts/77/edit` |
| 78 | Leather Gym Bags: Function, Moisture Care and Durability | `leather-gym-bags-style-functionality-durability` | `https://api-staging.artisanleatherom.com/admin/posts/78/edit` |

## Content Verification

- English, Arabic, and Bangla titles, excerpts, body content, and SEO metadata are present for all eight records.
- Every stored field semantically matches its approved corrected JSON payload.
- IDs and slugs match the pre-update records exactly; no URL changed.
- Internal links passed the controlled importer's validation during execution.
- The records remain unpublished with `is_published = false` and `published_at = null`.
- `featured_image` remains `null`, and no unauthorized image was referenced or uploaded.
- No unrelated post or product was targeted by the update commands.

### Sanitizer normalization

The HTML sanitizer safely encoded `=` inside three localized query strings as `&#61;` in stored HTML. For example, `?lang=ar` is stored as `?lang&#61;ar`. Browsers interpret these identically. A normalized comparison of all approved fields reported **zero semantic mismatches**.

## Remaining Publishing Blockers

1. Fluent Arabic editorial review.
2. Fluent Bangla editorial review.
3. Approval and manual upload of authorized featured images.
4. Final product availability, specification, pre-order, and CTA recheck immediately before publication.
5. Owner approval before publishing or promoting any article to production.

## Rollback Procedure

Rollback is not required. If later approved, prepare one partial-import JSON file per ID from the pre-execution backup, run the controlled importer in dry-run mode, verify exactly eight updates and no conflicts, then execute against staging only. Do not use raw SQL or change the preserved slugs.

