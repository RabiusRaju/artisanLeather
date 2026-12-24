# Storefront routing proposal — not applied

The repository Caddyfile is local PHP only. Obtain the actual server export first.
Inside the storefront route, after authentication, staging noindex headers,
API, sitemap, robots, assets and existing non-legal bot handlers, replace
only the SPA fallback with the contents of scripts/phase1.caddy. Exclude the
three legal paths from earlier bot handlers. Preserve the frontend root.
For staging substitute the staging API host in both upstreams and Host headers;
provide upstream authentication via a server-only secret in both proxy blocks
if required. Never forward visitor credentials. Keep API and admin sites separate.
Validate the merged file with caddy validate --config /etc/caddy/Caddyfile
before any approved reload. Only the isolated snippet passed validation.

Test GET and HEAD with browser and Googlebot in EN and ?lang=ar for each
legal page, valid and missing /product, /collections and /blog slugs,
and /invalid-phase-one. Require 404 on missing paths, 200 on valid pages,
no redirect loops, preserved queries and no cached bot/browser crossover.
Test static assets and account/checkout deep links. Verify upstream outage
returns a service error, not a false 404. Validate staging authentication first.
Route checks add an upstream lookup per dynamic browser document request;
measure latency and retain edge rate limits. Do not apply without approval.
