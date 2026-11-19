#!/usr/bin/env bash
#
# Run `composer q` on PHP 8.5, the SDK's only supported version, from the
# pre-push gate.
#
# composer.lock is not committed, so a consumer resolves the dependencies
# afresh. The checkout's vendor/ may be stale or resolved on another PHP, so
# this copies the tracked files into a throwaway directory, runs
# `composer update` there, then `composer q`.
#
# The binary comes from Herd (php85), or from PHP_85 when set. A missing
# binary, or one that reports another version, fails the gate rather than
# being skipped.
set -euo pipefail

version=8.5
php="${PHP_85:-$HOME/Library/Application Support/Herd/bin/php85}"
root="$(git rev-parse --show-toplevel)"
composer="$(command -v composer)" || { echo "q-all-php: composer is not on PATH" >&2; exit 1; }

if [ ! -x "$php" ]; then
  echo "q-all-php: no PHP $version binary at $php; set PHP_85" >&2
  exit 1
fi
actual="$("$php" -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
if [ "$actual" != "$version" ]; then
  echo "q-all-php: $php is PHP $actual, not $version" >&2
  exit 1
fi

work="$(mktemp -d "${TMPDIR:-/tmp}/sdk-q.XXXXXX")"
trap 'rm -rf "$work"' EXIT

(cd "$root" && git ls-files -z | xargs -0 tar -cf -) | tar -xf - -C "$work"
cd "$work"

# Composer starts vendor/bin tools through `#!/usr/bin/env php`, so they run
# on whichever php is first on PATH, not the one running Composer. A php link
# to the 8.5 binary goes first.
mkdir -p "$work/.bin"
ln -s "$php" "$work/.bin/php"
export PATH="$work/.bin:$PATH"

# --no-scripts: the only install script installs the git hooks, which belong
# to the checkout, not this copy.
"$php" "$composer" update --no-interaction --prefer-dist --no-progress --no-scripts
"$php" "$composer" q
echo "q-all-php: composer q passed on PHP $version"
