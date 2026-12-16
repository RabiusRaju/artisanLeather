# Secure Local-to-Staging Content Database Workflow

This workflow permits controlled content preparation against the isolated staging database. It never authorizes production access, publication, deployment, migration, seeding, schema changes, or destructive database operations.

## Security architecture

```text
Local Laravel/content tooling
  -> 127.0.0.1:13306
  -> encrypted SSH tunnel
  -> VPS 127.0.0.1:3306
  -> dedicated staging-only MySQL user
  -> artisan_leather_staging
```

MySQL remains bound to server localhost. The dedicated content user has only `SELECT`, `INSERT`, `UPDATE`, and `DELETE` on `artisan_leather_staging.*`. It has no global, grant, schema modification, or production database privileges.

## Local secret configuration

- File: `backend/.env.staging.local`
- Required permission: `600`
- Git status: ignored by `backend/.gitignore`
- Never print, commit, email, paste into prompts, or copy into project documentation.
- Preserve `backend/.env`; the staging file is not a replacement for local development configuration.

## Start the tunnel

Foreground mode is preferred because closing the terminal closes access automatically:

```bash
cd backend
./bin/staging-db-tunnel
```

Optional background mode:

```bash
cd backend
./bin/staging-db-tunnel --background
```

The tunnel binds only to local `127.0.0.1:13306` and forwards to server `127.0.0.1:3306`.

## Mandatory read-only verification

With the tunnel running in another terminal:

```bash
cd backend
./bin/verify-staging-db
```

The verifier refuses to continue unless:

1. `APP_ENV` is exactly `staging`.
2. `DB_DATABASE` is exactly `artisan_leather_staging`.
3. The endpoint is exactly `127.0.0.1:13306`.
4. The credential file has permission `600`.
5. The user has only the approved staging content privileges.
6. Production database access is denied.

## Permanent content workflow

1. Prepare localized SEO content and reviewable JSON.
2. Validate JSON locally against the current Product/Post importer contract.
3. Start the SSH tunnel.
4. Run the mandatory read-only verifier.
5. Run the future controlled importer in dry-run mode.
6. Review duplicate, slug, localization, SEO, sanitization, relationship, and image-dependency results.
7. Obtain explicit owner approval for the exact staging write.
8. Import into staging as an unpublished draft using Eloquent and a transaction.
9. Verify through the deployed staging admin and storefront/API where applicable.
10. Record staging IDs and an Eloquent-based rollback procedure for only the newly created test/draft records.

## Controlled importer commands

The wrapper loads the git-ignored `backend/.env.staging.local` without changing `backend/.env`. It also forces local-only mail, queue, broadcast, cache, and session drivers for the command process.

Dry-run is the default and always rolls back its transaction:

```bash
cd backend
./bin/artisan-staging-content post ../content-drafts/article.json
./bin/artisan-staging-content product ../content-drafts/product.json --category=wallets
```

Existing-record partial validation requires a stable staging record ID:

```bash
./bin/artisan-staging-content post update.json --mode=partial --record-id=42
./bin/artisan-staging-content product update.json --mode=partial --record-id=93
```

Only after a successful dry-run and separate owner approval for the exact file may the same command be repeated with `--execute`. Never add `--execute` during routine content drafting or validation.

The command refuses to run unless all of these match exactly:

- environment `staging` or the local dotenv selector `staging.local`;
- database `artisan_leather_staging`;
- endpoint `127.0.0.1:13306`;
- dedicated user `artisan_content_staging`;
- live `SELECT DATABASE()` identity `artisan_leather_staging`.

New posts are forced to unpublished with no publication date. New products are forced inactive and non-featured. Updates preserve existing publication/activation state. Product creation requires `--category=<id-or-slug>`. Product images, stock, category review, and status remain manual; Post featured image and publication date remain manual.

The importer validates the current Filament JSON contract, localized content, protected slugs, duplicates, SEO lengths, post HTML sanitization, product category, manual-image policy, and internal Product/Post/Collection links. It uses Eloquent and a database transaction; it provides no deletion operation.

## Prohibited operations

- Production database connectivity or production credentials.
- Public MySQL exposure or remote port `3306` access.
- Migrations, seeders, resets, truncation, schema modification, or raw SQL content writes.
- Query-builder updates that bypass Eloquent slug protection.
- Automatic image upload, email, payment, notification, webhook, analytics, or queue side effects.
- Treating direct database access as proof that deployed staging code works.
- Any write before a successful dry run and separate owner approval.

## Incident rule

Stop immediately if the database identity, environment, privileges, slug, target record, unpublished state, or expected change set differs from the approved plan. Close the tunnel and report the mismatch without attempting a corrective write.
