# Integration review — December 2026

## Sources reviewed

- Existing root AGENTS.md supplied by the owner in chat.
- PROJECT_HANDOFF.md supplied by the owner (last reviewed 2 November 2026).
- DEPLOYMENT.md text supplied by the owner, including newer staging rules.
- Prior content-agent guidelines and Artisan Leather brand strategy from the conversation.

## Review conclusions

| Earlier generic workflow | Project-specific revision |
| --- | --- |
| Generic database/model setup or creation | Existing Laravel 13/Filament 4 importer/exporter is the preferred content bridge; content-only tasks do not change app source/schema |
| Save drafts in database by default | File-first draft, verified JSON format and explicit approval for any local/staging save; production import/publication separately authorized |
| Generic English and Arabic guidance | EN/AR product workflow, supported EN/AR/BN blog fields, actual language mappings and RTL/alternate metadata verified |
| Generic technical SEO | React Helmet output plus Laravel crawler prerender, Caddy routing, dynamic sitemap and robots, existing localized structured data |
| Any image upload/optimization | Manual Filament images, approved primary/gallery order, documented media validation and storage boundaries |
| Generic production caution | Preserve root Git/change rules, dev staging autodeploy and main production autodeploy; no push/deploy for content preparation |
| Generic availability labels | Verify actual product CTA and inventory contract including Ready to Ship, Pre-order, Sold Out and Enquire; protect operational data |
| Generic keyword research | Existing GA4/Search Console can inform priorities through authorized read-only data; no fabricated metrics |

## Important decisions

- Keep one root developer instruction file, one existing project handoff and one deployment guide. Append only the dedicated routing section; do not replace or duplicate existing developer instructions.
- Content agents are specialized workflows that Codex can follow, not separately installed autonomous processes.
- No hard-coded JSON examples are supplied: source files/export payloads are required to establish the real schema, exact localized keys, data types and save/import defaults.
- No deployment SSH details, credentials, IP, server secrets or private data are copied into the pack. Existing deployment docs remain authoritative. Technical or infrastructure risks should be handled separately by the developer workflow.
- The provided handoff predates the staging deployment notes. Preserve the newer documented staging separation and have Codex confirm current workflow behavior in source.

## Verification boundary

This was a documentation/agent integration review, not a full application source-code, live SEO or security audit. The actual importer, model fields, admin forms, database, source configuration, current catalog, analytics and live pages were not inspected. The content agent must verify these before producing executable/importable payloads. No application tests, migrations, writes, imports, deployments or publication were performed.

Run the first read-only onboarding prompt in README.md after installing the directory.
