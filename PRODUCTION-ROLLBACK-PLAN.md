# Rollback — NO-GO until rehearsal
The single production workflow never auto-restores data or starts a second deployment. On failure stop additional main pushes, temporarily disable deploy-production.yml and drain its queue. Check the server flock before assuming that a cancelled runner stopped SSH. If storage/framework/release-incomplete exists leave it intact until reconciliation; the two legacy markers below are obsolete. During maintenance an older index may still be available via Caddy; keep API writes paused. Verify the private recovery hook's SHA-bound snapshot and paired rollback build. If an order may have succeeded, reconcile the original key, confirmation, order and stock before accepting another attempt. No down migration or live dump restore. Only after owner-reviewed recovery, marker reconciliation and approval archive the incomplete marker outside the application and re-enable the new workflow alone. Do not bypass by clearing the marker to retry.
No verified deployed artifact supplied. A prior build that permits bank transfer, unkeyed orders, unconsented marketing or unsafe retries is NOT a compatible rollback. Require signed immutable known-good paired artifacts, matching PHP dependencies, public assets, boot check and private isolated restore with live checkout schema. Run idempotency, invalid-key, race, inventory, email, tracking and payment checks against that specific build with fakes. Record checksums and test log. Never assume a green local current build establishes prior artifact safety.

After separate authorization pause writes, stop deployments, retain all current order evidence, remove approval marker and check rollback artifact privately. Keep site offline until verified. Use a verified release directory with backend and frontend, never extract full backup over live. Do not delete hashed assets or private files.
```sh
set -euo pipefail
cd /var/www/artisanleather/backend
php artisan down
test -f storage/framework/down
rm -f storage/framework/release-approved storage/framework/release-backend
cd /root/al-rollback
sha256sum -c --status SHA256SUMS
test -s backend/artisan && test -s frontend/index.html
rsync -ani --exclude='.env*' --exclude='/storage/' --exclude='/bootstrap/cache/' --exclude='/public/storage' --exclude='/public/images/' --exclude='/public/uploads/' --exclude='/public/media/' --exclude='/private/' --exclude='*.key' --exclude='*.pem' backend/ /var/www/artisanleather/backend/
rsync -ani --ignore-existing --exclude='.env*' --exclude='/index.html' --exclude='/storage/' --exclude='/media/' --exclude='/uploads/' --exclude='/private/' frontend/ /var/www/artisanleather/frontend/
```
Review private collision list, lingering files and symlinks before proceeding. If verified and separately approved run same commands with -ai instead of -ani. Then:
```sh
set -euo pipefail
cd /var/www/artisanleather/backend
test -f storage/framework/down
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan filament:optimize
sh /root/al-review/check-production-migrations.sh
cd /var/www/artisanleather/frontend
install -m644 /root/al-rollback/frontend/index.html .index-rollback
mv -f .index-rollback index.html
```
Preserve checkout_attempts, existing confirmations, all 56 posts, customers, prices, inventory, media and newer orders. No migration rollback, database replacement or media deletion. If stale artifacts conflict, remain offline for forward repair. No Caddy operation for an unapplied proposal. If routing was later changed, validate the backed-up source and imported files separately and obtain explicit reload approval. Verify DB counts and order ledger privately, CAPI/Purchase false, payment allowlist, symlinks and no incompatible code before separate approval to reopen using php artisan up.
