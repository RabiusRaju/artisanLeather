## Artisan Leather Content and SEO Workflow

For article creation, Leather Journal research, product listing content, translation, content planning, SEO auditing, and marketing copy, also read `aiAgent/AGENTS.md` and `aiAgent/PROJECT-CONTEXT.md`, then the relevant specialist workflow:

- `aiAgent/BLOG-AGENT.md` for blog posts.
- `aiAgent/PRODUCT-AGENT.md` and `aiAgent/PRODUCT-INPUT.md` for product listings.
- `aiAgent/JSON-IMPORT.md` whenever generating or preparing product/post imports.
- `aiAgent/SEO-AUDIT.md` for SEO investigation.
- `aiAgent/CONTENT-PLAN.md` for editorial planning.
- `aiAgent/QUALITY-GATE.md` before handing off any content/import package.

The existing root development, privacy, database, Git, staging and deployment rules remain in force. The content workflow supplements them, not overrides them. Read `PROJECT_HANDOFF.md` before substantial work and `DEPLOYMENT.md` before release/infrastructure changes. If the current implementation differs from the documentation, inspect the source, report the discrepancy, and ask for clarification if the difference affects safety or output.

Content-only tasks must use the existing Filament product/post JSON export/import workflow where suitable, rather than modifications to application code or direct database writes. Generate reviewable drafts by default. Verify the actual payload schema from the importer/exporter; never guess it. Images remain manually uploaded. Do not import, publish, change stock/prices, commit, push, deploy or modify production without explicit approval for that specific action/environment. Audit tasks are read-only.
