#!/usr/bin/env bash
#
# Sign off the open release-please PR when its diff is release-only.
# Usage: scripts/release-signoff.sh [-n]   (-n prints the verdict, posts nothing)
#
# Signoffs come from the local pre-push gate, which never runs on the Release PR:
# release-please opens it through the API. Its diff is only the changelog and the
# version manifest, and every commit it releases was signed off when it merged, so
# this signs that diff and nothing else. The file list comes from the API; nothing
# from the PR is checked out or run. scripts/release.sh calls this, then merges
# the PR.
set -euo pipefail

release_files=(CHANGELOG.md .release-please-manifest.json)
branch=release-please--branches--main

dry=0
[ "${1:-}" != -n ] || dry=1
repo="$(gh repo view --json nameWithOwner --jq .nameWithOwner)"
die() { echo "release-signoff: $*" >&2; exit 1; }

pr="$(gh pr list -R "$repo" --head "$branch" --state open --json number,headRefOid,headRepositoryOwner \
  --jq '.[] | "\(.number)\t\(.headRefOid)\t\(.headRepositoryOwner.login)"' | head -1)"
if [ -z "$pr" ]; then
  echo "release-signoff: no open Release PR on $branch"
  exit 0
fi
IFS=$'\t' read -r num sha owner <<<"$pr"
[ "$owner" = "${repo%%/*}" ] || die "PR #$num comes from a fork ($owner); not signed."

head_sha() { gh api "repos/$repo/pulls/$num" --jq .head.sha; }

# A rename lists its old path too, so code moved onto an allowed name fails.
files="$(gh api --paginate "repos/$repo/pulls/$num/files" \
  --jq '.[] | .filename, (.previous_filename // empty)' | sort -u)"
[ -n "$files" ] || die "PR #$num lists no files; refusing to sign an empty diff."

allowed=()
for f in "${release_files[@]}"; do allowed+=(-e "$f"); done
unexpected="$(grep -vxF "${allowed[@]}" <<<"$files" || true)"
if [ -n "$unexpected" ]; then
  printf '%s\n' "$unexpected" >&2
  die "PR #$num changes files outside ${release_files[*]}; not signed. Run the local gate on it."
fi

# The list was read for the PR's current head; if the head moved, it no longer describes it.
[ "$(head_sha)" = "$sha" ] || die "PR #$num head moved past $sha while its files were read; run me again."

if [ "$dry" = 1 ]; then
  echo "release-signoff: dry run: PR #$num ($sha) is release-only; would post signoff/tests and signoff/lint"
  exit 0
fi
for context in signoff/tests signoff/lint; do
  gh api --method POST "repos/$repo/statuses/$sha" -f state=success -f context="$context" \
    -f description="release-only diff: ${release_files[*]}" >/dev/null
  echo "release-signoff: posted $context on $sha (PR #$num)"
done
