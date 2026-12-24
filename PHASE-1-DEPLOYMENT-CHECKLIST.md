# Release gates

- Confirm remote main, migration ledger, active host roots and authenticated staging access.
- Snapshot categories, settings, posts, migration ledger, frontend, backend and Caddy; verify restoration offline.
- Compare homepage settings and category slugs with migration 000003. Skip if already applied; protect owner edits.
- Obtain Arabic signoff. Validate merged Caddy configuration. Obtain staging approval before deployment.
- Deploy backend before edge rules and frontend. Verify unauthenticated 401 and authenticated staging noindex.
- Compare both user agents against all CSV rows using rendered browser DOM and raw bot HTML. Block external tracking during browser tests. Compare identity, HTTP, redirects, robots, metadata, links, JSON-LD, alternates and sitemap sets.
- Test desktop/mobile RTL, language switching, filters, legal pages, invalid paths and tracking configuration without conversions.
- Require zero unexplained differences and separate production approval.
