# Staging Dry-Run Report

Date: 16 December 2026  
Environment: isolated cloud staging database through the approved SSH tunnel  
Mode: dry-run transaction rollback; no inserts, updates, publication, image upload, commit, push, or deployment

## Environment verification

- Database identity: `artisan_leather_staging`
- Restricted user privileges: `SELECT`, `INSERT`, `UPDATE`, and `DELETE` on staging only
- Production database access: denied
- Count before validation: 93 products / 44 posts
- Count after validation: 93 products / 44 posts

## Results

| File | Proposed action | Slug | Result |
| --- | --- | --- | --- |
| `01-best-leather-duffel-bags-men-oman.json` | Create unpublished post | `best-leather-duffel-bags-men-oman` | Passed |
| `02-buffalo-vs-cowhide-leather.json` | Create unpublished post | `buffalo-leather-vs-cowhide` | Passed |
| `03-leather-travel-bag-sizes.json` | Create unpublished post | `leather-travel-bag-sizes-day-bag-weekender-duffel` | Passed |
| `04-leather-weekender-short-trips.json` | Create unpublished post | `leather-weekender-bag-short-trips` | Passed |
| `05-leather-gym-bags.json` | Create unpublished post | `leather-gym-bags-style-functionality-durability` | Passed |

## Validation observations

- Expected new records if later approved: 5
- Expected updates: 0
- Duplicate slug/title conflicts: 0
- Missing internal product, collection, or published-blog links: 0
- English, Arabic, and Bangla required fields: present
- HTML sanitization and import validation: passed through the controlled importer
- SEO title and description limits: passed
- Image import references: none
- Featured-image dependency: all five need owner-authorized manual image upload
- Publication state after any approved execution: importer will force each new post to unpublished with no publication date

The numeric IDs displayed during dry-run are temporary auto-increment candidates and are not reserved records because each transaction was rolled back.

## Approval decision required

Review the topic differentiation in `CONTENT-AUDIT.md`, especially the replacement of the overlapping travel-bag topic. No execution should occur until the owner approves the content and image plan.
