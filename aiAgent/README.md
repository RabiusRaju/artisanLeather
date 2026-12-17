# Artisan Leather — Content & SEO Agent Pack

Version 2.0 | Project-specific edition | 15 December 2026

This pack supplements the existing developer instructions. It is not a replacement for root `AGENTS.md`, `PROJECT_HANDOFF.md`, `DEPLOYMENT.md`, or existing Claude instructions.

## Install (one time)

1. Back up or replace the earlier **aiAgent/** folder only, preserving any owner-written changes. Copy this new `aiAgent/` directory into the repository root.
2. Append the section in [ROOT-AGENTS-ADDENDUM.md](ROOT-AGENTS-ADDENDUM.md) to the existing root `AGENTS.md` once. Do not overwrite the root file or merge the full content pack into it.
3. If an earlier routing section already references this folder, consolidate it instead of adding a duplicate. If using Claude, reference the same routing from the existing Claude instructions as appropriate; do not maintain a conflicting copy.
4. Open Codex at the repository root and run the onboarding prompt below. This pack consists of Markdown instructions, not runnable code, and does not itself install an integration, publish content or create autonomous agents.

## First prompt — read-only onboarding

> Read root AGENTS.md, PROJECT_HANDOFF.md, aiAgent/AGENTS.md, aiAgent/PROJECT-CONTEXT.md, aiAgent/JSON-IMPORT.md and aiAgent/SEO-AUDIT.md. Verify the actual product and post JSON export/import contracts in the current source code, including localized fields, create/update behaviour, defaults and validation. Perform the read-only SEO/content audit. Return a prioritized report with evidence and proposed next actions. Do not edit the application, database, configuration, write to production, deploy, push, or import content.

## Everyday prompts

| Task | Prompt to give Codex |
| --- | --- |
| Plan blog articles | Follow aiAgent/BLOG-AGENT.md and propose five non-duplicate topics with evidence and intent. |
| Write a blog | Follow aiAgent/BLOG-AGENT.md and JSON-IMPORT.md. Create an import-ready draft for the approved topic using the verified existing Filament schema. |
| Add product | Follow aiAgent/PRODUCT-AGENT.md, SUPPLIER-REFERENCES.md, IMAGE-ASSET-GUIDELINES.md and JSON-IMPORT.md. Use verified product facts and authorized photos to create a reviewable import package. |
| Improve existing product | Follow aiAgent/PRODUCT-AGENT.md. Use an export of the exact product and prepare a content-only update; preserve stock, prices, ordering and relationships. |
| Audit SEO | Follow aiAgent/SEO-AUDIT.md in read-only mode. |
| Plan next month | Follow aiAgent/CONTENT-PLAN.md and use available Search Console and catalog data. |
| Check content | Follow aiAgent/QUALITY-GATE.md and return pass/fail/blocked for each relevant check. |

## Files

- [AGENTS.md](AGENTS.md): master content rules and task routing
- [PROJECT-CONTEXT.md](PROJECT-CONTEXT.md): project-specific boundaries and architecture
- [JSON-IMPORT.md](JSON-IMPORT.md): review-first Filament import procedure shared by products/posts
- [BLOG-AGENT.md](BLOG-AGENT.md): research, drafting, localization and output
- [PRODUCT-AGENT.md](PRODUCT-AGENT.md): product onboarding and improvements
- [PRODUCT-INPUT.md](PRODUCT-INPUT.md): owner/supplier fact template (not an import format)
- [SEO-AUDIT.md](SEO-AUDIT.md): initial and ongoing audit
- [CONTENT-PLAN.md](CONTENT-PLAN.md): editorial backlog and measurement
- [QUALITY-GATE.md](QUALITY-GATE.md): shared checks and handoff report
- [ROOT-AGENTS-ADDENDUM.md](ROOT-AGENTS-ADDENDUM.md): text to append to root developer instructions
- [REVIEW-NOTES.md](REVIEW-NOTES.md): integration review and limitations
- [SUPPLIER-REFERENCES.md](SUPPLIER-REFERENCES.md): unapproved sourcing leads and item-specific supplier verification workflow
- [DESIGN-REFERENCES.md](DESIGN-REFERENCES.md): original presentation and marketing research boundaries
- [IMAGE-ASSET-GUIDELINES.md](IMAGE-ASSET-GUIDELINES.md): image rights, fidelity, manifest and approval requirements

Use JSON files generated against the current verified import contract documented in JSON-IMPORT.md and recheck the implementation when the admin importer changes. Product category, stock, status, images and other operational fields remain manual; post publication date and featured image remain manual. Keep work products in a user-approved local location outside application/public directories (e.g. a private scratch folder). Do not commit private supplier information, exported business data or credentials.
