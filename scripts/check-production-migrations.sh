#!/bin/sh
# Run from the production backend only. Never return a count after a failed command.
set -eu
export LC_ALL=C
status=$(php artisan migrate:status --no-ansi 2>/dev/null) || { echo STOP; exit 1; }
test -n "$status" || exit 1
printf '%s\n' "$status" | awk '
  /[0-9][0-9][0-9][0-9]_[0-9][0-9]_[0-9][0-9]_[0-9]+_/ {
    if ($NF=="Ran") ran++
    else if ($NF=="Pending") pending++
    else bad++
    if (/create_checkout_attempts_table/) attempt=$NF
    next
  }
  /Pending|ERROR|Exception/{bad++}
  END {
    if (!ran || bad) {print "STOP: unrecognized status"; exit 1}
    print "Ran",ran,"Pending",pending+0,"attempts",attempt?attempt:"absent"
    if (pending) exit 1
  }'
