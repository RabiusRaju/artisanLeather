#!/usr/bin/env bash
# No network, Laravel, or live files. Test both a clean ledger and failed status calls.
set -euo pipefail
base=$PWD
work=$(mktemp -d)
trap 'rm -rf -- "$work"' EXIT
mkdir -p "$work/backend/database/migrations" "$work/bin"
cp backend/database/migrations/*checkout_attempts_table.php "$work/backend/database/migrations/"
cd "$work"
reject() { if "$@" >/dev/null 2>&1; then echo 'Guard accepted unsafe input'; exit 1; fi; }
bash "$base/scripts/release-guard.sh"
touch backend/database/migrations/extra_checkout_attempts.php
reject bash "$base/scripts/release-guard.sh"
rm backend/database/migrations/extra_checkout_attempts.php
printf '\n' >> backend/database/migrations/*checkout_attempts_table.php
reject bash "$base/scripts/release-guard.sh"
printf '%s\n' '#!/bin/sh' 'printf "%s\n" "$SAMPLE"' 'exit "$RC"' > bin/php
chmod 700 bin/php
export PATH="$work/bin:$PATH" RC=0 SAMPLE='2026_12_23_000001_reviewed ... [1] Ran'
check="$base/scripts/check-production-migrations.sh"
sh "$check" >/dev/null
RC=1 reject sh "$check"
SAMPLE='' reject sh "$check"
SAMPLE='2026_12_23_000001_other ... Pending' reject sh "$check"
SAMPLE='unexpected output' reject sh "$check"
SAMPLE='2026_12_23_000001_reviewed ... [1] Ran
2026_12_23_000002_other ... Pending' reject sh "$check"
echo 'Migration guard checks passed'
