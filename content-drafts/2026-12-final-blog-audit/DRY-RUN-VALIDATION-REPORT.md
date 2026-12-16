# Controlled Import Dry-run Report

Date: 16 December 2026

## Safety verification

- SSH tunnel: passed.
- Target database: exactly `artisan_leather_staging`.
- Restricted account privileges: `SELECT`, `INSERT`, `UPDATE`, and `DELETE` on staging only.
- Production database access: denied.
- Before counts: 93 products / 49 posts.
- Target records: eight existing unpublished posts.

## Results

| ID | Action | Preserved slug | Result |
|---:|---|---|---|
| 52 | update | `leather-care-oman-heat-humidity-parked-cars` | Passed; rolled back |
| 53 | update | `what-is-leather-patina-which-leathers-develop-it` | Passed; rolled back |
| 54 | update | `best-leather-gifts-for-men-oman` | Passed; rolled back |
| 74 | update | `best-leather-duffel-bags-men-oman` | Passed; rolled back |
| 75 | update | `buffalo-leather-vs-cowhide` | Passed; rolled back |
| 76 | update | `leather-travel-bag-sizes-day-bag-weekender-duffel` | Passed; rolled back |
| 77 | update | `leather-weekender-bag-short-trips` | Passed; rolled back |
| 78 | update | `leather-gym-bags-style-functionality-durability` | Passed; rolled back |

Expected execution result: **8 updates, 0 creates, 0 deletes**.

## Validation covered

- JSON parsed successfully.
- Partial Post validation passed.
- Existing slug validation passed.
- All referenced internal product, collection, and published blog paths resolved in staging.
- Imported HTML passed the existing sanitizer path during dry-run.
- Featured image warning was expected; no image reference was imported.
- Existing publication status would be preserved by the importer.

## Proof of no staging write

After all eight dry-runs, the same records were exported read-only and compared byte for byte with the pre-edit backup. They matched. Counts remained 93 products / 49 posts.

## Files

- Backup: `backups/staging-posts-52-53-54-74-75-76-77-78-before.json`
- Corrected payloads: `corrected-json/*.json`
- No `--execute` command was run.

