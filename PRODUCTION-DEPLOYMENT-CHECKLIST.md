# Automatic production deployment — HOLD before first push

This replaces the two manual production jobs and all older direct sync instructions. There is no separate dispatch, marker approval or manual schema step. An authorized main push is the release trigger. Do not push this revision merely to test the connection. No live release, backup, restore or worker activation has been performed here.

## Read-only now (VPS shell)
```sh
set -eu
cd /var/www/artisanleather/backend
test "$(pwd -P)" = /var/www/artisanleather/backend
test -L public/storage && test "$(realpath public/storage)" = "$(realpath storage/app/public)" || exit 1
test ! -e storage/framework/release-approved && test ! -e storage/framework/release-backend || exit 1
php artisan tinker --execute='abort_unless(app()->environment("production") && DB::selectOne("SELECT DATABASE() AS db")->db==="artisan_leather" && config("services.meta_capi.enabled")===false && config("services.meta_capi.purchase_enabled")===false,403); echo "FLAGS_OK";' 2>/dev/null | grep -qx FLAGS_OK || exit 1
sh /root/al-review/check-production-migrations.sh || exit 1
mysql --batch -N artisan_leather -e 'SELECT COUNT(*) FROM products; SELECT COUNT(*) FROM posts WHERE is_published=1 AND published_at IS NOT NULL AND published_at<=NOW(); SELECT COUNT(*) FROM orders; SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND engine<>"InnoDB";'
find storage/app/public -type f | wc -l
df -h /root /var/www
```
Copy reviewed scripts/check-production-migrations.sh privately first or stream via SSH. Failed status is STOP, never zero. Compare owner MySQL ledger, publication scope and database name. Verify remote public methods manually in private; whitelisted local config only. Confirm media locations and no overlapping rsync paths. Check stale approvals, maintenance support and FPM opcache. Read CADDY-CONFIGURATION-CHANGES.md separately. Owner must verify GitHub destination secrets privately, host trust and action versions. No guarantee against a misdirected secret, unprotected alternative disks, symlink collisions or server-specific media. Production backend rsync still overwrites matching source paths; require approved dry run with identical switches. Frontend ignores existing assets: check hash/size collisions or STOP.


## Before the first push only
Protect main with required reviews and owner review of the workflow, dependency locks and scripts. Independently confirm pinned SSH host key in HOSTINGER_KNOWN_HOSTS; use a restricted deployment account with an isolated server-side recovery service, never a general-purpose shared login. Require GitHub Actions enabled. Review actual SSH user privileges, PHP 8.4 compatibility and maintenance-file ownership, MySQL InnoDB, SSH trust, private storage and queue isolation. Disable/drain old automatic workflows before updating their definitions; do not disable repository-wide Actions. Owner only, after authorization:

~~~sh
set -eu
for w in deploy-backend.yml deploy-frontend.yml; do
  gh workflow disable "$w"
  gh workflow view "$w" --json state --jq .state | grep -qx disabled_manually || exit 1
  gh api --paginate "repos/{owner}/{repo}/actions/workflows/$w/runs?per_page=100" --jq '.workflow_runs[]|select(.status!="completed")|.id'
done
~~~
Cancel any waiting/running legacy IDs individually and verify VPS writes have finished. Block old reruns. The new workflow has a different filename and needs no normal per-push approval. Confirm its registration and repository branch rules. Never re-enable the two deleted files. One production concurrency group (pending pushes may coalesce), one nonblocking server flock. A stale SHA fails verification. Both Laravel and storefront must build and pass tests before remote access. Verify the private lock directory exists at /var/lib/artisan-release, is outside Caddy and writable only by the release account. Require pinned host keys, private artifact retention and PHP-FPM cache invalidation strategy. No Caddy activation in this workflow.

## Required recovery adapter — NOT provisioned by this commit
VPS owner must provide /usr/local/sbin/artisan-verified-recovery, a root-owned executable (no group/world write) outside deployment. Verify its trusted chain and independent authenticated evidence. No arbitrary release code should execute as root. Arguments: phase, full SHA and private bundle path. Exit 0 and print only VERIFIED after each successful check. Never echo database dumps, hashes of private data, settings or raw errors. Missing, timed out, failed or unexpected output stops release. Do not install a stub returning a constant. Validate it in isolation against a failed backup and incompatible rollback. Required contract:
- preflight: verify release authorization, recovery rehearsal and checksummed compatible paired rollback artifact, encrypted external capacity, observed product/post counts and customer/order high-water marks; reject active CAPI, Purchase, unowned media/file collisions, non-transactional tables or unreviewed schema differences. Ensure no conflicting Jobs, stale workers or opcache problems; verify durable stop on all writers including cron/admin. Require valid disk mappings, production PHP platform requirements and old-build compatibility with the additive schema. Run exact artifact/destination dry-run; deny any overwrite outside approved code. Validate the previously reported routing, canonical, rendered-browser and 404 gates or require separate explicit release risk acceptance.
- snapshot: under maintenance after drain, perform fresh database/media/private storage/environment and deployed version snapshots. Verify checksums and restore a copy in an offline isolated disposable environment with workers, mail, analytics and network disabled. Compare protected business data, including 56 articles and 93 products. Abort on mismatches. Back up linked targets and external buckets as well as site tree. Require verified offsite copy. Keep owner evidence by SHA outside web and deployment paths.
- verify: before reopening, compare live and snapshot data for posts (including translations, IDs, dates, SEO and embeds), products, orders, order lines, customers, inventory, stock movements, payment history, inventory references and uploaded media. Only expected delta is the additive ledger/table, no changes to business rows. Check both caches, PHP-FPM, public storage, hashed assets, cookies, checkout maintenance handling, flags and no new workers. Preserve the independent rollback build. Fail closed without evidence; a printed success alone is not a rehearsal.

## Backup — authorized only, root bash
Prepare encrypted mounted volume /mnt/al-backup outside deployment, verify space. Use protected socket defaults, no inline passwords. Confirm DB identity and all tables transactional first. Pause editorial work, drain checkout and all writers, keep workers disabled and incoming traffic held independently from deploy scripts. Capture pre-window snapshot before maintenance and a final consistent snapshot after drain; run backup block twice using distinct folders. Include external symlink targets, all other private disks and imported files outside /etc/caddy using owner-reviewed absolute paths. Offsite encrypted copy and tested isolated restore required.
```sh
set -euo pipefail
umask 077
mountpoint -q /mnt/al-backup || exit 1
B=$(mktemp -d /mnt/al-backup/al.XXXXXXXX)
cd /var/www/artisanleather/backend
mysqldump --single-transaction --quick --events --routines --triggers --no-tablespaces artisan_leather | gzip > "$B/db.sql.gz"
gzip -t "$B/db.sql.gz"
tar -C / -czf "$B/site.tgz" var/www/artisanleather etc/caddy etc/systemd/system
tar -tzf "$B/site.tgz" >/dev/null
find storage/app/public -type f -exec sha256sum {} + > "$B/media.sha256"
test -s "$B/media.sha256"
mysql --batch --skip-column-names artisan_leather -e 'SELECT * FROM posts ORDER BY id; SELECT * FROM products ORDER BY id;' | sha256sum > "$B/content.sha256"
(cd "$B" && sha256sum db.sql.gz site.tgz media.sha256 content.sha256 > SHA256SUMS && sha256sum -c SHA256SUMS)
```
Privately record current code hashes and recent order IDs. Capture external service environments, Caddy imports, media versions and any private credentials outside site separately. Never share backup files. Restore to disconnected disposable machine only, no production credentials/network, mail and workers off. Verify DB restore counts, protected row hashes, media checksums, application boot, full metadata, rollback idempotency and no active bank. Stop without evidence.


## Sequence after approval only
The owner pushes reviewed main. Do not manually run any migration or second workflow. Review the actual push SHA in Actions and require successful tests/build and a current SHA. The remote private bundle lives outside public directories; flock spans the release. Guards run before writes. Maintenance + release-incomplete marker, verified snapshot, exact reviewed additive migration, backend rsync (no delete), cache checks and DB/config verification, existing-asset collision checks, frontend files then atomic index switch, final integrity checks, maintenance exit, release-current. No blanket migrations, queue workers, old schema scripts, catalog imports or Caddy reload. No idempotency table pruning. Expected protected baseline 56 published, 93 products; stop for legitimate count drift and explicitly review it. Resuming stale tabs must require a refresh and manual reconciliation, not automatic retries.

~~~sh
set -eu
test "$(git branch --show-current)" = main
SHA=$(git rev-parse HEAD)
test "$(gh api repos/{owner}/{repo}/commits/main --jq .sha)" = "$SHA"
gh run list --workflow deploy-production.yml --commit "$SHA" --limit 1 --json databaseId,headSha,status,conclusion
~~~
After verifying the returned run ID and SHA use gh run watch "$RUN" --exit-status. Require actual job success, not a skipped run. Verify inventory, metadata, 320 sitemap routes plus additions, EN/AR navigation, legal directives, no real order, API, consent and historical media. Keep both server flags false. Recheck migration status from the correct production root. If blocked, use PRODUCTION-ROLLBACK-PLAN.md, never rerun over an incomplete release.

## Jacket release — hold until separately approved
1. Review commit, automatic main deployment triggers and migration allowlist. Stop if the workflow rejects the jacket migration or would run unrelated migrations. No push until authorized.
2. Verify restore on isolated infrastructure: consistent database backup, uploads, prior backend and frontend assets, environment and encryption keys stored securely. Record migration ledger and current SHA.
3. Schedule a write pause. Verify target environment and pending schema. Apply only the reviewed additive jacket migration before serving new backend code. Check tables, permissions and migration ledger; stop on partial DDL.
4. Release matching backend, refresh caches and workers, then switch frontend. Verify legacy products, stock, order history, sitemap, canonicals, tracking isolation and disabled payment methods. Keep jackets inactive.
5. Require separate owner approval for category, product import and publication after supplier review, privacy/retention review and English/Arabic checkout acceptance.
