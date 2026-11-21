#!/usr/bin/env bash
#
# Release from this machine. Run it from a clean checkout of main after merging
# to main; it is safe to run again.
# Usage: scripts/release.sh [-n]   (-n: release-please --dry-run, nothing changed)
#
#   1. release-please github-release: when a Release PR has merged, cut its git
#      tag and GitHub release.
#   2. release-please release-pr: open or update the one Release PR with the
#      next version and changelog from the conventional commits since the last
#      release.
#   3. scripts/release-signoff.sh signs that PR when its diff is release-only,
#      then the PR is squash-merged and step 1 runs again to tag it.
set -euo pipefail

cd "$(git rev-parse --show-toplevel)"
die() { echo "release: $*" >&2; exit 1; }

dry=()
[ "${1:-}" != -n ] || dry=(--dry-run)
rp_version=17.11.2
branch=release-please--branches--main

git fetch -q origin main
[ -z "$(git status --porcelain)" ] || die "the tree is dirty; release from a clean checkout of main."
[ "$(git rev-parse HEAD)" = "$(git rev-parse origin/main)" ] || die "HEAD is not origin/main; check out origin/main first."

repo="$(gh repo view --json nameWithOwner --jq .nameWithOwner)"
rp() {
  npx --yes "release-please@$rp_version" "$@" --token "$(gh auth token)" --repo-url "$repo" \
    --config-file release-please-config.json --manifest-file .release-please-manifest.json "${dry[@]}"
}

rp github-release
rp release-pr
if [ "${#dry[@]}" != 0 ]; then
  scripts/release-signoff.sh -n
  exit 0
fi
scripts/release-signoff.sh

num="$(gh pr list -R "$repo" --head "$branch" --state open --json number --jq '.[0].number // empty')"
if [ -n "$num" ]; then
  gh pr merge "$num" -R "$repo" --squash
  rp github-release
  echo "release: merged the Release PR and tagged $(gh release view -R "$repo" --json tagName --jq .tagName)"
fi
