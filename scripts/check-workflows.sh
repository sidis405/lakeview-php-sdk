#!/usr/bin/env bash
#
# GitHub Actions are not used: every check runs in the local pre-push gate and
# every release step is a local script. Fail when HEAD carries a file under
# .github/workflows that .github/workflows-allowed does not name, so a workflow
# cannot come back without someone writing down why it must run on GitHub.
#
# .github/workflows-allowed: one line per file, `<file name> <reason>`. Blank
# lines and lines starting with # are ignored. A line without a reason fails.
set -euo pipefail

cd "$(git rev-parse --show-toplevel)"

list=.github/workflows-allowed
if ! git cat-file -e "HEAD:$list" 2>/dev/null; then
  echo "check-workflows: $list is missing from HEAD." >&2
  exit 1
fi

allowed="$(git show "HEAD:$list" | sed -e '/^[[:space:]]*#/d' -e '/^[[:space:]]*$/d')"
status=0

while read -r name reason; do
  [ -n "$name" ] || continue
  if [ -z "$reason" ]; then
    echo "check-workflows: $list names $name without a reason." >&2
    status=1
  fi
done <<<"$allowed"

names="$(awk '{ print $1 }' <<<"$allowed")"
while read -r path; do
  [ -n "$path" ] || continue
  if ! grep -qxF "${path#.github/workflows/}" <<<"$names"; then
    echo "check-workflows: $path is not in $list; checks belong in the local gate, not GitHub Actions." >&2
    status=1
  fi
done <<<"$(git ls-tree -r --name-only HEAD -- .github/workflows)"

[ "$status" = 1 ] || echo "check-workflows: every file under .github/workflows is allowed."
exit "$status"
