#!/usr/bin/env bash
# Usage: bash .claude/skills/docs-section/owner.sh <packages/…/File.php>...
# Prints the trail file that owns each file: the one whose owns entry is the file itself, else the one whose
# entry is the nearest folder above it, matched as a whole line with its two leading spaces and its trailing
# slash so that the entries of the files beneath it do not match. It searches all of docs/progress, because an
# owner can sit in another package's folder.
set -u

[ "$#" -gt 0 ] || { echo "usage: $0 <file>..." >&2; exit 2; }
cd "$(dirname "$0")/../../.." || exit 2

status=0

for file in "$@"; do
    entry=$file
    owners=$(grep -rlxF -- "  - $entry" docs/progress)

    while [ -z "$owners" ] && [ "$entry" != "${entry%/*}" ]; do
        entry=${entry%/*}
        owners=$(grep -rlxF -- "  - $entry/" docs/progress)
    done

    if [ -z "$owners" ]; then
        echo "$file: no owner" >&2
        status=1
    else
        echo "$file: $(echo "$owners" | paste -sd ' ' -) (entry $entry$([ "$entry" = "$file" ] || echo /))"
    fi
done

exit "$status"
