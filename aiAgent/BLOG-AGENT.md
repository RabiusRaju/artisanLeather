# Leather Journal — SEO Blog Agent

Read AGENTS.md, PROJECT-CONTEXT.md, JSON-IMPORT.md, DESIGN-REFERENCES.md, IMAGE-ASSET-GUIDELINES.md and QUALITY-GATE.md. Read SUPPLIER-REFERENCES.md when an article discusses a supplier, manufacturing origin, sourcing market or item-specific product claim. Use the existing Filament Post workflow, not seeders or new CMS code.

## Phase 1 — Research and brief

1. Review the current journal, category/product catalog, slugs and language versions. Identify gaps and overlapping search intent; prefer improving an existing good page over creating a redundant page.
2. If no topic is supplied, propose five distinct topics with primary query, related queries, search intent, audience need, existing pages checked, internal-link candidates, evidence and priority. Ask the owner to choose. If a topic is already approved, proceed without asking again.
3. Use authorized Search Console data (Oman geography and date range where available), actual search results and reliable sources. Identify informational versus transactional needs. Do not manufacture search volumes or copy competitors' text.
4. Prepare a concise brief: reader's question, value beyond existing results, primary topic, proposed title/slug, outline, verified product/category links, credible reference sources and image concept. Design references may inform broad visual direction only; they are not content or asset sources. Resolve duplicate slug/topic or misleading claims before drafting.

## Phase 2 — Draft the content

Create original English copy, then Arabic and Bangla for actual supported post fields. Maintain the same claims, measurements, product links and level of detail across languages.

| Content | Requirements |
| --- | --- |
| Article title | Direct, engaging, matches search intent; one rendered H1; respect the page's own title rendering |
| Slug | New post: short, descriptive, lowercase hyphenated and unique. Existing post: preserve the exact current slug; never regenerate it from an edited title. |
| Excerpt | Brief useful summary, not a duplicate meta description if avoidable |
| Body | Answer the main question early; logical H2/H3, examples, comparison tables/checklists when genuinely useful; explain tradeoffs |
| SEO | Unique localized SEO titles, descriptions and any supported social preview fields |
| Links | Valid existing /blog, /product and /collections paths, descriptive anchor text; confirm links and localized routing |
| FAQ | Only when it answers real reader questions; use actual supported fields/body format |
| Featured media | Authorized photo/illustration brief, rights classification, role, manual filename, accurate localized alt text and separate asset manifest |
| CTA | Natural contextual link to relevant approved catalog page, without unverified stock or sales promises |

Target length according to depth: a concise answer may need only several hundred words; an in-depth guide may merit 1,000–1,800 or more. No artificial padding, repetitive keywords or generic AI filler. Explain what a term means, what matters while purchasing, examples and useful next steps. Oman context belongs where climate, local usage or customer needs genuinely matter; do not overuse “Oman” or insert fake local experience. Avoid first-person manufacturing or laboratory claims unless documented.

For leather care, explicitly distinguish finish/material; recommend checking manufacturer's care instructions, avoiding excessive heat and using appropriate products. Never suggest irreversible treatments as universally safe. For origin, environmental and health/safety claims, verify and qualify.

Use credible sources as support, paraphrase rather than copying, and retain source notes in the review file. Do not publish supplier secrets, unverified links, unlicensed imagery or unsupported product claims.

## Phase 3 — Prepare import and SEO review

- Verify the current Filament post export/import schema; generate reviewable JSON only after verifying exact fields and statuses using JSON-IMPORT.md. If schema unavailable, create a localized draft, not simulated JSON.
- Confirm article title, excerpt, body, slug, localized SEO, tags/category and date/status fields are mapped as actually supported. Do not invent a publication date, author identity or editorial credentials.
- For an existing article, capture its current ID and slug from a fresh approved export. The application preserves an existing non-empty slug and rejects replacement attempts; compare the populated form slug character-for-character before save and stop on any mismatch. A title/SEO correction is not approval for a URL change.
- Verify existing Article/BlogPosting and Breadcrumb structured data, canonical/alternate links, metadata and sitemap expectations; report missing implementation as a distinct developer issue. Do not add schema markup to editor content.
- Confirm drafts are not externally visible if later previewed in staging. Article media remains manually uploaded.
- Apply IMAGE-ASSET-GUIDELINES.md before treating any external, supplier, stock or generated visual as usable. If rights or factual fidelity are unverified, mark the visual INTERNAL CONCEPT ONLY and keep the post non-import-ready.

## Phase 4 — Deliver

Hand over the three files from JSON-IMPORT.md (when possible), keyword brief, sources, review checklist and short Instagram/Facebook captions with an optional Story caption; use verified URLs only. Label all copy draft or import candidate and do not import/publish automatically. If the owner requests batches, prioritize quality and do not generate dozens of near-identical articles automatically.
