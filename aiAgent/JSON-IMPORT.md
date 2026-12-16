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
- Slug protection for existing records is mandatory. Capture the exact current slug before import, include it in the review diff, and verify the populated form still contains that exact value before save. Product and Post imports preserve an existing non-empty slug in both partial and replace modes and reject a different incoming slug. Any unexpected slug difference means STOP and do not save.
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

## Controlled cloud-staging validation

When the owner explicitly requests database-backed staging validation, follow `STAGING-DATABASE.md` and use the staging-only wrapper. File preparation and Filament review remain the default workflow.

```bash
cd backend
./bin/staging-db-tunnel

# In another terminal: mandatory identity/privilege check
./bin/verify-staging-db

# Transactional dry-run; no persistent write
./bin/artisan-staging-content post ../content-drafts/article.json
./bin/artisan-staging-content product ../content-drafts/product.json --category=wallets
```

Use `--mode=partial --record-id=<staging-id>` only for an explicitly identified existing staging record. Omitted fields and current publication/activation status are preserved. A supplied different slug is rejected. Explicit empty Product repeater arrays clear only that supplied repeater during an approved execution; omission preserves it.

`--execute` is never implied by approval to validate. It requires a separate approval naming the exact staging files. The importer cannot connect to production, publish posts, activate products, upload images, set stock, run migrations, or delete records.

## 5. Verified current Product JSON contract

Verified against `backend/app/Filament/Resources/Products/ProductResource.php`. The importer accepts either the flat object below or the same object under a top-level `product` key. `bullet_points` is accepted as an alias for `details`, and a nested `seo` object is normalized to the supported meta fields. Images are never imported by this JSON workflow.

```json
{
  "name": "Required English string",
  "name_ar": "Optional Arabic string",
  "slug": "Optional unique slug",
  "sku": "Optional unique SKU",
  "tagline": "Optional English string",
  "tagline_ar": "Optional Arabic string",
  "tags": ["English tag"],
  "tags_ar": ["Arabic tag"],
  "description": "Required English string",
  "description_ar": "Optional Arabic string",
  "story_title": "Optional English string",
  "story_title_ar": "Optional Arabic string",
  "story_body": "Optional English string",
  "story_body_ar": "Optional Arabic string",
  "material": "Optional verified English material",
  "material_ar": "Optional verified Arabic material",
  "leather_type": "Optional verified English leather type",
  "leather_type_ar": "Optional verified Arabic leather type",
  "origin": "Optional item-specific verified origin",
  "origin_ar": "Optional item-specific verified origin in Arabic",
  "price": "Optional numeric OMR value",
  "cta_type": "add_to_cart | pre_order | enquire_only | sold_out",
  "cta_label": "Optional English label",
  "cta_label_ar": "Optional Arabic label",
  "cta_note": "Optional English note",
  "cta_note_ar": "Optional Arabic note",
  "youtube_video_url": "Optional URL string",
  "dimensions": "Optional verified dimensions",
  "dimensions_ar": "Optional verified Arabic dimensions",
  "care": "Optional English care text",
  "care_ar": "Optional Arabic care text",
  "shipping": "Optional owner-approved item-specific policy",
  "shipping_ar": "Optional owner-approved Arabic policy",
  "meta_title": "Optional English SEO title",
  "meta_description": "Optional English SEO description",
  "meta_title_ar": "Optional Arabic SEO title",
  "meta_description_ar": "Optional Arabic SEO description",
  "details": [{"detail":"Required English string","detail_ar":"Optional Arabic string","sort_order":0}],
  "colors": [{"name":"Required English string","name_ar":"Optional Arabic string","hex":"#8B4513","sort_order":0}],
  "specifications": [{"label":"Required English string","value":"Required English string","label_ar":"Optional Arabic string","value_ar":"Optional Arabic string","sort_order":0}],
  "faqs": [{"question":"Required English string","answer":"Required English string","question_ar":"Optional Arabic string","answer_ar":"Optional Arabic string","is_active":true,"sort_order":0}],
  "image_notes": {"upload_images_manually":true}
}
```

Manual Product steps after import: select the required `category_id`; review optional `brand_id`, badge, display order, active/featured status, price and CTA; configure stock/inventory; manually upload, order, label and describe authorized images; review bulk pricing and sharing fields. These operational fields are not part of the verified export/import payload and must not be invented. Partial mode validates only supplied supported fields and preserves omitted fields. For repeaters, omission preserves the current value while an explicitly supplied empty array clears that repeater. Complete/replace mode requires the core English name and description. Review every cleared repeater before saving.

Existing Product rule: importing `name` without `slug` preserves the saved slug, and a different incoming slug is rejected. Include the exported slug when practical for a clear review diff and verify it before save. For a new Product only, omission intentionally allows unique slug generation during initial creation.

## 6. Verified current Post JSON contract

Verified against `backend/app/Filament/Resources/Blog/PostResource.php`. The importer accepts either the flat object below or the same object under a top-level `post` key. A nested `seo` object is normalized to the corresponding localized meta fields. The featured image remains manual.

```json
{
  "title": "Required English string",
  "slug": "Optional unique slug",
  "excerpt": "Required English string",
  "content": "Required English safe rich-text HTML",
  "title_ar": "Optional Arabic string",
  "excerpt_ar": "Optional Arabic string",
  "content_ar": "Optional Arabic safe rich-text HTML",
  "title_bn": "Optional Bangla string",
  "excerpt_bn": "Optional Bangla string",
  "content_bn": "Optional Bangla safe rich-text HTML",
  "category": "care-guide | style-tips | leather-knowledge | news | general",
  "author": "Optional string",
  "read_time": 4,
  "tags": ["tag"],
  "is_published": false,
  "featured_image_alt": "Optional English alt text",
  "featured_image_alt_ar": "Optional Arabic alt text, maximum 125 characters",
  "featured_image_alt_bn": "Optional Bangla alt text, maximum 125 characters",
  "featured_image_caption": "Optional English caption, maximum 500 characters",
  "featured_image_caption_ar": "Optional Arabic caption, maximum 500 characters",
  "featured_image_caption_bn": "Optional Bangla caption, maximum 500 characters",
  "featured_image_source": "photograph | ai_generated | null",
  "meta_title": "Optional English title, maximum 70 characters",
  "meta_description": "Optional English description, maximum 170 characters",
  "meta_title_ar": "Optional Arabic title, maximum 70 characters",
  "meta_description_ar": "Optional Arabic description, maximum 170 characters",
  "meta_title_bn": "Optional Bangla title, maximum 70 characters",
  "meta_description_bn": "Optional Bangla description, maximum 170 characters",
  "social_caption": "Optional non-persisted review text",
  "social_caption_ar": "Optional non-persisted review text",
  "image_notes": {"upload_featured_image_manually":true}
}
```

Manual Post steps after import: upload and verify the authorized featured image; review category, author, tags and publication status; set or confirm `published_at`; then review all English, Arabic and supported Bangla tabs before saving. `published_at` is not imported. Public visibility requires both a published toggle and an eligible publication date. English content save recalculates read time, so imported `read_time` is advisory. Partial mode validates supplied supported fields and preserves omitted fields; complete/replace mode requires English title, excerpt and content. Imported English, Arabic and Bangla body HTML is sanitized server-side before it fills the form, but editorial review remains required.

Featured-image metadata is independent from the image upload. `featured_image_source` controls a standard localized public disclosure only; it does not prove ownership, permission, provenance, or commercial-use authorization. Use `photograph` only for an approved photographic/editorial composition and `ai_generated` for generated editorial imagery. Do not repeat the standard AI disclosure inside a caption. Omitted metadata fields remain unchanged in partial mode, while explicit `null` values clear only the supplied field.

Existing Post rule: importing `title` without `slug` preserves the saved slug, and a different incoming slug is rejected. Include the exported slug when practical for a clear review diff and verify it before save. For a new Post only, omission intentionally allows unique slug generation during initial creation.

## 7. Research and asset gate before JSON generation

Before producing either schema, apply SUPPLIER-REFERENCES.md for item-specific supplier/origin verification, DESIGN-REFERENCES.md only for non-copying presentation research, and IMAGE-ASSET-GUIDELINES.md for authorization and fidelity. Product JSON must remain NOT IMPORT-READY when required identity, category, approved price, CTA/availability, origin claims or image authorization are unresolved. Post JSON must remain NOT IMPORT-READY when factual sourcing, internal links, publication intent or featured-media rights are unresolved.
