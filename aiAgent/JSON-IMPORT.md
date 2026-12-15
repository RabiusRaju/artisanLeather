# Product and Post JSON Import — Review-first Workflow

This is the default bridge between AI-generated content and the existing Filament admin. It does not define the app's JSON schema. The current importer/exporter is the source of truth. Do not implement a new import feature as part of a content task.

## 1. Discover and document the exact contract (read-only)

- Locate product/post JSON import and export actions, helper/services, form schema, validation rules, model fields/casts, relationships, enum values and defaults.
- Use an authorized representative export or official template from the current admin version if available. Keep any private export outside public/committed folders; redact private fields before sharing. If no safe export/source access, ask the owner for a sanitized template or relevant code.
- Determine create vs edit requirements, record identity, whether an importer only populates a form or also saves, draft/visibility defaults, required fields, field types/lengths, locale suffixes/nesting, relationship IDs, array shapes, rich-text representation, per-tab selection, omitted vs null vs empty behaviour, and any side effects.
- Verify product SKU/ordering, category/brand lookup, stock, prices, CTA flags and image handling. Verify post status/publication date, category/tag fields and actual localized rich-content/SEO support. Do not assume particular field names.
- Produce a concise field mapping (meaning, exact key/path, data type, required/optional, locale, evidence from source/export). Reuse it only when verified against the current version.

## 2. Generate the appropriate import package

- New record: use the verified create workflow and required keys only. Resolve actual category/brand IDs and required defaults from the current environment. Do not invent identities, copy unrelated IDs, supply placeholder values, or force publish flags.
- Existing record: identify exact record by stable ID/SKU and slug from an approved fresh export. Preserve all fields outside approved scope, including prices, stock, ordering, images, status, associations, and existing translations. Verify how selected-tab import works. If the contract makes safe partial updates impossible, stop and propose an owner-reviewed manual edit; do not substitute full JSON replacement.
- Save only keys and values the importer accepts. JSON must parse cleanly with UTF-8, no comments/trailing commas, correct enum/data types and no secrets. Locale strings must be valid and correctly escaped. Use supported rich-text format and safe markup; no scripts, injected HTML, tracking snippets or arbitrary JSON-LD in the body.
- Do not include image binaries, arbitrary remote image URLs or unauthorized image uploads. Produce a separate manifest for manual images and alt text mapped to existing admin fields. Do not overwrite existing gallery unless specifically approved.
- No fake fallback data. If essential information or schema is unavailable, deliver a content draft clearly marked NOT IMPORT-READY instead of a guess. Unverified optional fields are omitted only if importer behaviour is known to be safe.

## 3. Validate offline, then review

Perform JSON parse/encoding validation, compare payload with current schema/example, check required fields and exact data types, confirm duplicates/identity and referenced IDs in the intended environment, and compare current vs proposed values. For update, explicitly list changed and preserved fields, affected tabs and expected behaviour. Use a safe offline validation method or existing non-writing validator. No live import as a dry run.

Provide:

- `<slug>.json` only if contract and essential facts verified; this is a candidate for review, not proof of successful import.
- `<slug>-review.md`: localized copy, SEO metadata, change preview, evidence URLs/notes/dates, missing facts, validation results, expected action/target environment.
- `<slug>-images.md`: approved filenames, role, order and localized alt text, with manual upload guidance.

Use user-approved private output location; do not put exports or content packages under public/build folders or auto-deploy paths. Do not add files to Git unless explicitly requested.

## 4. Owner review, optional preview, publish

1. Owner reviews content, facts, price/availability where relevant, JSON field diff and media consent.
2. Only if authorized, test the exact import in verified local/staging. Check whether import merely populates the form; preview field values/tabs before any authorized save. Confirm create/update target, status, order, inventory and locales. If no verified draft/unpublished state exists, use file-only review.
3. Verify preview via intended storefront and crawler output where authorized. Check existing pages remain unchanged and media references resolve. Do not create test orders or send messages.
4. Owner explicitly authorizes the exact production operation if desired. The owner may simply import manually through Filament. If asked to import on their behalf, use the documented admin workflow and least-privileged access, never direct DB writes or private endpoint guesses. Do not save/publish if the record target, status or effect differs from what was approved.
5. Report actual status (draft files, validation, staging preview, imported but unpublished, or published). Give exact URL/record only when verified.

No database migrations, seeders, production API mutations, bulk imports or Git deploys are needed to prepare routine blog/product content. Treat actual imports and publication as separate authorized actions.
