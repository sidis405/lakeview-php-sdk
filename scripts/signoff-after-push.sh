#!/usr/bin/env bash
#
# Automatic gh-signoff, invoked from the lefthook pre-push gate.
#
# The signoff/tests and signoff/lint commit statuses attest that the whole
# quality gate passed locally in the pre-push hook: `composer q` (Rector, Pint,
# PHPStan, Pest) on PHP 8.3, 8.4 and 8.5, through scripts/q-all-php.sh. This
# script posts them, so the attestation is automatic and nobody has to remember
# `gh signoff` on every PR.
#
# Timing: git has no post-push hook, and pre-push fires before the commit
# reaches the remote, so the status cannot be posted inline (GitHub rejects a
# status for a SHA it does not yet have). Instead we detach a short poller that
# waits for the pushed HEAD to appear on the remote, then signs off. If the push
# is rejected (a sibling gate failed, or the push is a non-fast-forward), the
# SHA never lands, the poll times out, and nothing is signed. The signoff can
# therefore only ever follow a push that actually passed the gate.
#
# The poller starts after the gate passed, so its window only has to outlast
# the push itself. Ten minutes leaves room for a slow network; a push that
# lands sooner is signed as soon as it lands.
#
# The statuses are posted straight to the commit-status endpoint by SHA rather
# than through `gh signoff create`. The extension resolves the current branch's
# upstream, and on the first push of a new branch this poller can see the SHA on
# the remote before `git push -u` has written the local tracking config, so the
# extension errors with "current branch is not tracking a remote branch".
# Posting by SHA has no such dependency. Do not swap this back to the extension.
#
# The gate tests the working tree, so a signoff is only true for the commit
# that tree is. Two rules follow, and both post nothing:
# - The working tree must equal HEAD. If `git status --porcelain` shows
#   anything (edits, staged changes, untracked files), the gate tested content
#   no commit holds. This one exits 1 and so fails the push: lefthook shows a
#   passed step as ✔️ whatever it printed, and a push that went through
#   unsigned was missed (a stray untracked .tmp/ in the app repo). The commits
#   stay unpushed, so a plain re-push on a clean tree reruns the gate; an empty
#   retry commit would not, since lefthook skips a push that changes no files.
# - Only a pushed SHA that equals the tested HEAD is signed; any other refuses
#   with a message and exits 0, so the push still goes ahead. pre-push hands us
#   `<local ref> <local sha> <remote ref> <remote sha>` lines on stdin
#   (`use_stdin: true` in lefthook.yml); any other SHA, such as the tip of
#   `git push origin other-branch`, was never tested and is refused. Deletes
#   (an all-zero local SHA) have nothing to sign and are skipped.
#
# lefthook runs this only after the gate passed (pre-push is piped), and it
# returns immediately, so apart from a dirty tree it never blocks the push.
set -u

dirty="$(git status --porcelain)"
if [ -n "$dirty" ]; then
  {
    echo "signoff: refused; the working tree differs from HEAD, so the gate tested uncommitted content. The push is stopped and nothing was signed."
    printf '%s\n' "$dirty" | head -n 10
    echo "Commit, move or delete these, then run the same git push again."
  } >&2
  exit 1
fi

sha="$(git rev-parse HEAD)"
zero_sha="0000000000000000000000000000000000000000"
pushes_head=false

while read -r local_ref local_sha _remote_ref _remote_sha; do
  [ -n "${local_sha:-}" ] || continue
  [ "$local_sha" = "$zero_sha" ] && continue
  if [ "$local_sha" = "$sha" ]; then
    pushes_head=true
  else
    echo "signoff: refused for $local_ref ($local_sha); the gate tested HEAD ($sha), not this commit."
  fi
done

if [ "$pushes_head" != true ]; then
  echo "signoff: refused; no pushed ref is HEAD ($sha), so nothing was signed."
  exit 0
fi
. "$(dirname "$0")/within.sh"
export -f within

repo="$(within 20 gh repo view --json nameWithOwner -q .nameWithOwner 2>/dev/null)" || exit 0
[ -n "$repo" ] || exit 0

signer="$(within 20 gh api user --jq '.name // .login' 2>/dev/null)"
[ -n "$signer" ] || signer="$(git config user.name)"

# In a worktree --git-dir is per worktree, so the common .git log belongs to
# another checkout. Print the path, so nobody has to know that.
log="$(git rev-parse --absolute-git-dir)/signoff-after-push.log"
echo "signoff: waiting for $sha to land; the verdict goes to $log"
printf "signoff: waiting for %s to land on %s\n" "$sha" "$repo" >"$log"

nohup bash -c '
  post_status() {
    for _try in 1 2 3; do
      if within 20 gh api "repos/'"$repo"'/statuses/'"$sha"'" \
           -f state=success \
           -f context="signoff/$1" \
           -f description="'"$signer"' signed off" >/dev/null 2>&1; then
        return 0
      fi
      sleep 2
    done
    return 1
  }
  for attempt in $(seq 1 300); do
    within 20 gh api "repos/'"$repo"'/commits/'"$sha"'" >/dev/null 2>&1
    found=$?
    case $found in
      0) printf "signoff: attempt %s/300: landed\n" "$attempt" ;;
      124) printf "signoff: attempt %s/300: gh api timed out after 20s\n" "$attempt" ;;
      *) printf "signoff: attempt %s/300: not on the remote yet\n" "$attempt" ;;
    esac
    if [ "$found" -eq 0 ]; then
      for context in tests lint; do
        if ! post_status "$context"; then
          printf "signoff: FAILED to post signoff/%s for %s; re-push or report\n" "$context" "'"$sha"'"
          exit 1
        fi
      done
      printf "signoff: posted tests + lint for %s\n" "'"$sha"'"
      exit 0
    fi
    sleep 2
  done
  printf "signoff: HEAD %s never landed on %s within 10 min; nothing was signed; re-push or report\n" "'"$sha"'" "'"$repo"'"
  exit 1
' >>"$log" 2>&1 &

exit 0
