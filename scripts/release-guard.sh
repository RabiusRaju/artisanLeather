#!/usr/bin/env bash
set -euo pipefail
file=backend/database/migrations/2026_12_24_000004_create_checkout_attempts_table.php
test -f "$file" && test ! -L "$file"
digest=$(sha256sum "$file")
test "${digest%% *}" = 445bf17be6266b2aaec434f850f51f9750bb695b6ca603192391c7fc103ea821
test "$(find backend/database/migrations -name '*checkout_attempts*' -print)" = "$file"
