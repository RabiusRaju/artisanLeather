#!/usr/bin/env bash
# Called inside a private directory under a server-wide flock, not from a web root.
set -euo pipefail
umask 022
revision=${1:?}
[[ "$revision" =~ ^[0-9a-f]{40}$ ]]
bundle=$PWD
[[ "$bundle" == /var/lib/artisan-release/run.* ]]
site=/var/www/artisanleather
api=$site/backend
web=$site/frontend
gate=/usr/local/sbin/artisan-verified-recovery
attempt=2026_12_24_000004_create_checkout_attempts_table.php
fail() { echo "STOP: $1" >&2; exit 1; }
trap 'echo "STOP at line $LINENO; inspect maintenance and private release evidence" >&2' ERR
for path in "$api" "$web" "$api/storage" "$api/bootstrap/cache"; do
  test "$(realpath "$path")" = "$path"
done
test -f "$api/.env" && test ! -L "$api/.env" || fail environment
test -L "$api/public/storage"
test "$(realpath "$api/public/storage")" = "$(realpath "$api/storage/app/public")"
test -s "$web/index.html"
test -s frontend/index.html
test ! -e "$api/storage/framework/down"
test ! -e "$api/storage/framework/release-approved"
test ! -e "$api/storage/framework/release-backend"
test -x "$gate" && test ! -L "$gate" && test "$(stat -c %u "$gate")" = 0 || fail recovery-hook
test -z "$(find "$gate" -perm /022 -print)"
test "$(stat -c %u /usr/local/sbin)" = 0
test -z "$(find /usr/local/sbin -maxdepth 0 -perm /022 -print)"
verify() {
  local evidence
  evidence=$(timeout 1200 "$gate" "$1" "$revision" "$bundle" 2>/dev/null) || fail "$1"
  test "$evidence" = VERIFIED || fail "$1"
}
bash release-guard.sh
test -d "$api/storage/framework" && test -d "$api/storage/app/public"
test "$(realpath "$api/storage/framework")" = "$api/storage/framework"
test -z "$(find "$api/storage/framework" -maxdepth 1 -name 'release-*' -type l -print -quit)"
test -z "$(find frontend backend -type l -print -quit)"
test -z "$(find frontend backend -name '.env*' -print -quit)"
test -z "$(find backend/public -type f ! -name 'index.php' ! -name '.htaccess' ! -name 'pwa-sw.js' ! -name 'apple-touch-icon.png' ! -name 'favicon.ico' ! -name 'manifest.json' ! -path 'backend/public/build/*' ! -path 'backend/public/css/*' ! -path 'backend/public/fonts/*' ! -path 'backend/public/icons/*' ! -path 'backend/public/js/*' -print -quit)"
chmod -R u=rwX,go=rX backend frontend
test -z "$(find "$api" -path "$api/storage" -prune -o -path "$api/public/storage" -prune -o -type l -print -quit)"
test -z "$(find "$web" -type l -print -quit)"
test "$(realpath "$api/storage/app/public")" = "$api/storage/app/public"
test ! -e "$api/database/migrations/$attempt" || cmp -s "$api/database/migrations/$attempt" "$bundle/backend/database/migrations/$attempt"
test -z "$(find "$web" -maxdepth 1 -name '.entry-*' -print -quit)"
find "$bundle/frontend" -type f ! -path "$bundle/frontend/index.html" -print0 > "$bundle/files"
test -s "$bundle/files"
while IFS= read -r -d '' file; do
  relative=${file#"$bundle/frontend/"}
  if test -e "$web/$relative"; then cmp -s "$file" "$web/$relative" || fail asset-collision; fi
done < "$bundle/files"
cd "$api"
initial=$(php "$bundle/release-check.php" preflight 2>/dev/null)
test "$initial" = "$(test -f database/migrations/"$attempt" && echo ran || echo absent)"
sh "$bundle/check-production-migrations.sh"
test ! -e "$api/storage/framework/release-incomplete"
verify preflight
printf '%s\n' "$revision" > storage/framework/release-incomplete
php artisan down --retry=300 >/dev/null
test -f storage/framework/down
verify snapshot
before=$(sha256sum .env)
sh "$bundle/check-production-migrations.sh"
state=$(php "$bundle/release-check.php" preflight 2>/dev/null)
test "$state" = "$initial"
cd "$bundle"
bash release-guard.sh
cd "$api"
case "$state" in
  absent)
    php artisan migrate --realpath --path="$bundle/backend/database/migrations/$attempt" --force --no-interaction > "$bundle/migrate.log" 2>&1
    ;;
  ran) cmp -s "database/migrations/$attempt" "$bundle/backend/database/migrations/$attempt" ;;
  *) fail migration ;;
esac
test "$(php "$bundle/release-check.php" preflight 2>/dev/null)" = ran
echo "Reviewed additive schema ready; syncing backend"
test -f storage/framework/down
rsync -rlpt --delay-updates --exclude='.env*' --exclude='/storage/' --exclude='/bootstrap/cache/' \
  --exclude='/public/storage' --exclude='/public/media/' --exclude='/public/uploads/' --exclude='/public/images/' \
  --exclude='/private/' --exclude='*.pem' --exclude='*.key' "$bundle/backend/" "$api/" >"$bundle/backend.log" 2>&1
test "$before" = "$(sha256sum .env)"
test "$(realpath public/storage)" = "$(realpath storage/app/public)"
sh "$bundle/check-production-migrations.sh"
for task in package:discover config:cache route:cache view:cache filament:optimize; do
  php artisan "$task" >> "$bundle/backend.log" 2>&1
done
test "$(php "$bundle/release-check.php" ready 2>/dev/null)" = ran
test -f storage/framework/down
echo "Backend verified; preparing storefront"
cd "$web"
rsync -rpt --ignore-existing --exclude='/index.html' "$bundle/frontend/" "$web/" >"$bundle/frontend.log" 2>&1
while IFS= read -r -d '' file; do
  relative=${file#"$bundle/frontend/"}
  test "$(realpath "$web/$relative")" = "$web/$relative"
  cmp -s "$file" "$web/$relative" || fail asset-collision
done < "$bundle/files"
test -f "$api/storage/framework/down"
install -m 644 "$bundle/frontend/index.html" ".entry-$revision"
mv -f ".entry-$revision" index.html
cmp -s index.html "$bundle/frontend/index.html"
cd "$api"
test "$(php "$bundle/release-check.php" ready 2>/dev/null)" = ran
test "$before" = "$(sha256sum .env)"
verify verify
test -f storage/framework/down
php artisan up >/dev/null
test ! -f storage/framework/down
mv storage/framework/release-incomplete storage/framework/release-current
echo "Production release completed"
