# Candidate only — no activation
Owner filtered evidence: Caddy 2.11.4 active, headers/rewrite/proxy/file server and root, blog, collections, product, sitemap. No proof of actual precedence. No production runtime obtained locally. Do not replace the live configuration with a fragment.

## Read-only now
After local review, from the Mac project root with PROD set privately to the approved SSH alias, stream scripts only; no source uploads or raw JSON:
```sh
ssh -T "$PROD" 'sudo -n python3 -I -' < scripts/production-legal-candidate.py
```
The default mode reads loopback without proxies/redirects and adapts /etc/caddy/Caddyfile including imports. Confirm service source and correct Caddy binary privately. Nonidentical adapted and runtime JSON, match OR groups, wildcard hosts, conditional authentication, terminal/group ambiguity, unsupported prior rewrites, custom errors, multiple sites for the same host or unsupported SPA layout STOP. Only allowlisted labels, handler types and counts may be shared. Validate that any earlier rewrite or proxy scope, security headers and crawler lists are compatible. Do not weaken guards to force PASS. Environment substitutions must match service. Never share raw adaptation, environment, auth hashes, private files or validation logs.

## Candidate preparation only; not read-only, not authorized for activation
After successful inspection, use an isolated root-owned folder outside imports, not the storefront. Check SHA256 locally against copied scripts. Only validate trusted modules: provisioning may read service files. No reload, no config POST. On Mac:
```sh
set -eu
: "${PROD:?production SSH alias}"
ssh "$PROD" 'sudo -n install -d -m 700 /root/al-review'
for f in production-legal-candidate.py legal-only.caddy; do
  ssh -T "$PROD" "sudo -n install -m 600 /dev/stdin /root/al-review/$f" < "scripts/$f"
done
ssh "$PROD" 'sudo -n python3 -I /root/al-review/production-legal-candidate.py --candidate'
```
STOP unless full candidate PASS. Temporary native JSON deleted after validation; never install that JSON over Caddyfile. Local adapt and validate passed synthetic try_files + static server and rejected ambiguous examples. Grouped rewrite unsupported deliberately. This is not full VPS proof. Reconcile exact source import placement and validate again before approval. No reload command here.

scripts/legal-only.caddy contributes one crawler handler before SPA, strip final slash, preserve query via URI rewrite, omit cookies/auth upstream, no-store. Laravel legal tests EN/AR check localized body, canonical, en/ar/x-default, description, single H1 and robots. Serve equivalent visitor content. Never proxy admin/API or static traffic via the legal matcher. Separate scripts/main-storefront-fallback.caddy requires prior protected/static and crawler handlers, reviewed route-check upstream, 204 only for SPA; missing records 404, pass 429/5xx and timeout failures. Not merged or validated against VPS. Require 404 for unknown static and invalid slugs, valid assets/API/admin/media, header and TLS parity and cache checks. Laravel maintenance and backend timeouts must not be cached as permanent absence.

## Manual GET probes on VPS, no auth or credentials
```sh
for path in returns privacy terms; do
 for suffix in '' '/' '?lang=ar' '/?lang=ar'; do
  for base in https://api.artisanleatherom.com/prerender https://artisanleatherom.com; do
   curl -qsS --max-time 12 -A Googlebot -o /dev/null -w "$path$suffix %{http_code} %{content_type}\n" "$base/$path$suffix" || exit 1
   sleep 1
  done
 done
done
```
Only status labels and STOP/PASS. HTTP 200 alone is not a metadata pass. No separate reload approved.
