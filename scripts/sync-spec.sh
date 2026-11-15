#!/usr/bin/env bash
#
# Copy Lakeview's openapi/v1.json from its origin/main into this checkout.
#
#   scripts/sync-spec.sh            # overwrite openapi/v1.json
#   scripts/sync-spec.sh --check    # fail when openapi/v1.json differs from it
#
# The tests validate fixtures against the committed copy, so a copy that lags
# Lakeview keeps them green while the server already sends something else. The
# pre-push gate runs --check so a stale copy fails the push instead.
#
# Lakeview is the `lakeview` checkout next to this repo's main checkout (found
# through the shared git dir, so it works from any worktree), or LAKEVIEW_DIR.
set -euo pipefail

case "${1:-}" in
  "" | --check) ;;
  *) echo "sync-spec: unknown argument $1; expected --check or nothing" >&2; exit 2 ;;
esac

root="$(git rev-parse --show-toplevel)"
main_checkout="$(dirname "$(git rev-parse --path-format=absolute --git-common-dir)")"
lakeview="${LAKEVIEW_DIR:-$(dirname "$main_checkout")/lakeview}"
# A git hook exports GIT_DIR for this repo, which would make the commands below
# read this repo's origin/main instead of Lakeview's.
unset GIT_DIR GIT_WORK_TREE GIT_INDEX_FILE GIT_COMMON_DIR

git -C "$lakeview" rev-parse --git-dir >/dev/null 2>&1 \
  || { echo "sync-spec: no lakeview checkout at $lakeview; set LAKEVIEW_DIR" >&2; exit 1; }
git -C "$lakeview" fetch --quiet origin main

if [ "${1:-}" = "--check" ]; then
  if ! git -C "$lakeview" show origin/main:openapi/v1.json | cmp -s - "$root/openapi/v1.json"; then
    echo "sync-spec: openapi/v1.json differs from lakeview origin/main; run composer sync-spec and fix what fails" >&2
    exit 1
  fi
  echo "sync-spec: openapi/v1.json matches lakeview origin/main"
else
  git -C "$lakeview" show origin/main:openapi/v1.json >"$root/openapi/v1.json"
fi
