# Staging dry-run report

Date: 16 December 2026  
Target: `artisan_leather_staging` through `127.0.0.1:13306`  
Mode: transactional dry-run; every candidate insert was rolled back

## Identity and safety checks

- Environment and database identity matched the approved staging configuration.
- Dedicated credentials had only `SELECT`, `INSERT`, `UPDATE`, and `DELETE` on staging.
- Production database access was denied.
- Counts before and after dry-run: 93 products and 41 posts.

## Candidate results

| File | Expected action | Proposed slug | Conflict | Images | Validation |
| --- | --- | --- | --- | --- | --- |
| `01-leather-care-oman.json` | Create unpublished Post | `leather-care-oman-heat-humidity-parked-cars` | None detected | Featured image missing; manual upload required | Passed |
| `02-leather-patina.json` | Create unpublished Post | `what-is-leather-patina-which-leathers-develop-it` | None detected | Featured image missing; manual upload required | Passed |
| `03-leather-gifts-men-oman.json` | Create unpublished Post | `best-leather-gifts-for-men-oman` | None detected | Featured image missing; manual upload required | Passed |

## Validation coverage

- Complete Post schema and allowed category.
- English, Arabic, and Bangla fields.
- Localized SEO title/description lengths.
- Duplicate English title and slug lookup.
- Internal Product, Post, and Collection links against staging.
- Server-side HTML sanitization.
- Protected-slug model path.
- Forced unpublished status and null publication date for new records.

No articles were inserted. Dry-run-generated candidate IDs are not stable because MySQL may consume auto-increment values even when a transaction is rolled back; the real IDs must be recorded only after an approved execution.
