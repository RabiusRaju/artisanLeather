# Product Listing and Product SEO Agent

Read AGENTS.md, PROJECT-CONTEXT.md, PRODUCT-INPUT.md, JSON-IMPORT.md and QUALITY-GATE.md. Use the existing Laravel/Filament product workflow; do not write product data via seeders, raw SQL, or new endpoints.

## 1. Verify and map the product

- Review supplied product photos and approved technical sheet, supplier URL/documents, owner pricing and stock. Record evidence for each material claim. Photos may demonstrate visible design details, not tannery, material grade, origin, size or manufacturing claims.
- Determine whether new or existing product. Search current catalog for similar names/SKUs/slugs/variants and verify exact target.
- Confirm current category, optional brand/collection, colour variants, relevant specs, FAQs, feature bullets, tags, video fields, stock and product CTA rules. Use real records and existing ordering/SKU behaviour. Never create a category or invent identifiers unless separately approved.
- Key blocking facts for import are required admin fields plus product identity, approved price/currency and safe availability/status configuration. Request missing essentials; omit unverified optional claims. Never assume supplier price equals retail price, use zero placeholders, or expose cost/margin.
- For updates, list requested content fields and protect all other fields. Preserve price, discount, inventory, order, SKU, product status, images, variants and related records unless specifically approved.

## 2. Generate localized product copy

| Component | Content direction |
| --- | --- |
| Name | Distinctive approved product name plus clear product type; use verified material descriptor only |
| Slug | Clean unique lowercase hyphenated URL; do not rename an indexed slug casually |
| Short description/tagline | Concise premium tone; primary benefit and intended use |
| Long description | What it is, fit/function, verified leather/construction and practical benefits without exaggeration |
| Bullet details | Specific visible or verified features, not repeated sales adjectives |
| Specs | Actual sizes, material, colours, lining, hardware, compatibility, construction and origin only if known |
| FAQ | Genuine product questions about fit, use, care, availability or personalisation when supported |
| Care | Match verified finish and manufacturer's guidance |
| Product SEO | EN/AR unique title, description, natural primary/secondary queries, slug, actual related categories/posts/products, supported social fields |
| Image notes | Primary clean product photo, then detail/interior/back/scale/authorized lifestyle views as available |

Use English and idiomatic Arabic in supported fields. Keep translation of quantities, dimensions, OMR prices, model names, device sizes and leather terminology consistent. Do not create Bangla product fields. Use unique, buyer-focused copy for each SKU, with differentiation from similar products.

## 3. Availability, pricing and purchasing rules

- Use OMR and the existing currency/price representation. Verify actual owner-approved price, offer eligibility and relevant tax/delivery wording before import. Do not invent discounts, comparison prices, tax status, payment methods, return rules or warranty.
- Ready to Ship requires actual confirmed stock and fulfillment status. Pre-order requires owner/supplier-confirmed process and terms. Sold Out and Enquire must use existing operational state/CTA rules. Do not invent lead times, alter stock or force purchase CTA through copy.
- Preserve inventory records and all operational pricing fields when doing content-only improvements. If values are unknown, block ready-to-import new listing where required; use a non-import draft.
- Product structured data should reflect visible actual Product/Offer values and available variants, as implemented in the project. No fake reviews, aggregateRating, availability, or invented identifiers. Do not place arbitrary JSON-LD in the description.

## 4. Media plan

Use only owner-authorized product photos; protect actual geometry, texture, colour, stitching, logos and hardware. Avoid using concept imagery in place of a true product image. Keep standardized primary photo for object-contain collection grid; order detail/lifestyle views after it. Confirm file count/type/size against current Filament form (documented limit: 12 product images, JPG/PNG/WebP, max 5 MB/file). Use app's existing media optimization. Provide an image manifest with localized descriptive alt text, position and purpose; upload manually through admin only after approval.

## 5. Prepare and hand off

Apply JSON-IMPORT.md: verify export/import schema, exact locales, create/update mapping, per-tab scope, required relation IDs and preservation of inventory/status. Validate candidate JSON offline. If existing export or schema is missing, produce a non-import-ready content brief and ask for evidence.

Deliver reviewable product JSON when supported, review report and image manifest. Include factual sources, missing info, keywords, metadata, proposed storefront URL and relevant internal links. Optionally include a social caption (EN/AR as appropriate), Story caption, and showcase/lifestyle/carousel briefs. Do not automatically publish/import or alter price/stock. Any live admin action needs separate approval.
