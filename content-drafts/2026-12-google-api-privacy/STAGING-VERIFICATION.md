# Google API Privacy Disclosure — Staging Verification

Verified: 18 December 2026  
Environment: staging only

## Applied record change

- Database identity was verified as `artisan_leather_staging` before the write.
- The restricted staging user had only `SELECT`, `INSERT`, `UPDATE`, and `DELETE` on staging; production-schema access was denied.
- Legal page ID: `1`.
- Slug: `privacy`.
- Sections changed from seven to eight.
- The bilingual Google API disclosure was inserted at position five, immediately after `Cookies`.
- Existing English title, Arabic title, slug, URL, `last_updated`, existing sections, and unrelated legal content were preserved.
- Product/post counts remained `93`/`49` immediately after the update.

## Backup

Private backup:

`backend/storage/app/private/staging-backups/privacy-before-google-api-20261218-183717.json`

The backup permission is `0600`. It contains the complete pre-update staging privacy record and is outside the public web root.

## Browser verification

Authenticated checks used the deployed staging storefront and API.

Passed:

- Desktop English and Arabic.
- Tablet English and Arabic.
- Mobile English and Arabic.
- English uses `lang=en`, `dir=ltr`.
- Arabic uses `lang=ar`, `dir=rtl`; computed body direction is RTL.
- Language switching selects the correct localized section.
- The disclosure heading, contact address, policy URL, and all paragraphs render.
- No JavaScript console errors occurred.
- No visible clipping was found in the captured desktop, tablet, or mobile pages.
- Canonical behavior remains `https://artisanleatherom.com/privacy`.
- Existing page-level robots metadata remains `noindex,nofollow`.
- Unauthenticated requests to both staging hosts return `401` with `WWW-Authenticate`.
- Both staging hosts retain `X-Robots-Tag: noindex, nofollow, noarchive`.

Protected screenshots, all permission `0600`:

- `backend/storage/app/private/google-api-privacy-evidence/privacy-desktop-en.png`
- `backend/storage/app/private/google-api-privacy-evidence/privacy-desktop-ar.png`
- `backend/storage/app/private/google-api-privacy-evidence/privacy-tablet-en.png`
- `backend/storage/app/private/google-api-privacy-evidence/privacy-tablet-ar.png`
- `backend/storage/app/private/google-api-privacy-evidence/privacy-mobile-en.png`
- `backend/storage/app/private/google-api-privacy-evidence/privacy-mobile-ar.png`

## Link rendering limitation

The official Google API Services User Data Policy URL is present in both languages, but the current legal-page schema renders section bodies as plain text. The URL is therefore visible and copyable but is not a clickable anchor. No application code was changed because this staging task approved the legal-record addition, not a storefront deployment.

The smallest follow-up would be a narrowly tested legal-text linkifier that converts only valid `https://` URLs and email addresses into safe anchors while preserving all existing text. This requires separate code/deployment approval.

## Rollback procedure

1. Reopen the approved SSH tunnel and run `backend/bin/verify-staging-db`.
2. Confirm the database is exactly `artisan_leather_staging` and production access is denied.
3. Load the private backup file listed above.
4. In a database transaction, lock legal page ID `1`, confirm its slug is still `privacy`, and replace only its `sections` value with the backup's original `sections` value.
5. Preserve the current title, Arabic title, slug, URL, SEO behavior, and unrelated legal records.
6. Verify the section count returns from eight to seven and rerun authenticated English/Arabic responsive checks.

The temporary Basic Auth credential file, temporary CDP script, and temporary Chrome profile were deleted after verification. No plaintext password was printed or retained.
