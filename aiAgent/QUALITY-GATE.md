# Content quality gate and handoff format

Before delivering any article, product listing or import package, run applicable checks and label each PASS / FAIL / BLOCKED / NOT APPLICABLE. Report observable evidence; a failed or blocked essential check means NOT READY TO IMPORT. A successful offline check is not proof of a successful admin import.

## Checklist

- [ ] Scope and environment verified; root developer rules preserved.
- [ ] Product identity/record/category and duplicate titles/slugs checked against available current data.
- [ ] Search intent and natural keyword usage; page is genuinely original, useful and appropriately local.
- [ ] Factual claims backed by approved source/evidence; essential commerce facts confirmed; optional unknowns omitted.
- [ ] Brand voice and accurate EN/AR; supported blog BN; translations consistent with all units, names and facts.
- [ ] Correct title, meta description, slug, accessible heading structure; no unsupported canonical/structured-data modifications, fake reviews or keywords.
- [ ] Existing internal URLs verified where possible; unverified links marked, not presented as live.
- [ ] Authorized photos, manual image manifest, gallery order, useful localized alt text, actual image constraints verified where possible.
- [ ] Exact current import format and field mapping verified; parsed valid UTF-8 JSON; no fabricated keys, enum values or IDs.
- [ ] Correct create/update target and selected tabs; omitted/null/empty semantics checked; protected fields preserved.
- [ ] Existing record slug captured before editing and unchanged after form population/import; any name/title-triggered slug regeneration was blocked before save.
- [ ] No source modifications, DB writes, Git pushes, deployments, production changes, unauthorized access, sensitive data or credentials in output.
- [ ] Actual draft/visibility/import status and approvals documented; no assumed successful action.

## Handoff report (use this structure)

1. **Task and result** — new blog/new product/update/audit, title/SKU/slug, intended environment, current status (draft files/validated candidate/staging preview/etc.).
2. **Editorial and SEO** — audience, primary keyword and related queries, intent, proposed public path, titles/descriptions by supported language, related article/product links.
3. **Facts and evidence** — verified fact/source/date, outstanding questions, unavailable research, constraints. Show source URLs or relevant repository file paths with line numbers; never reveal private costs/credentials.
4. **Deliverables** — exact generated paths including import JSON (if eligible), review file, image manifest, optional social text; list changed/preserved fields for updates and selected import scope.
5. **Validation** — exact checks/commands run, results, unverified surfaces, and actual import contract evidence. Clearly separate offline checks from authorized staging render and production smoke checks. If no app code changed, do not imply lint/build/tests were run.
6. **Safety and effects** — files/data modified, whether any storage/media changes, DB migrations or env changes are needed (normally none), potential risk; distinguish recommendations from actions.
7. **Next decision** — missing facts to supply, approve copy, authorize staging preview or manually import. Publication requires separate explicit production approval.

For approved technical changes, use the root AGENTS.md completion format and validate admin create/edit, migration/model/API, storefront EN/AR/RTL, desktop/mobile, SEO/prerender and deployment implications. Use appropriate backend checks from backend/ and frontend checks from frontend/. Do not run such tests against production.
