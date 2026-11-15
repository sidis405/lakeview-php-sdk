#!/usr/bin/env bash
#
# Run `composer q` on every PHP version the SDK supports, the way CI's matrix
# does, from the pre-push gate.
#
#   scripts/q-all-php.sh            # 8.3, 8.4 and 8.5
#   scripts/q-all-php.sh 8.4        # just the versions named
#
# composer.lock is not committed, so each CI leg resolves the dependencies
# afresh for its own PHP version, and 8.5 can get newer packages than 8.3. The
# checkout's vendor/ was resolved for one version only, so each leg here copies
# the tracked files into its own throwaway directory, runs `composer update`
# there with that version's PHP, then `composer q`. The legs run side by side.
#
# Each version's binary comes from Herd (php83, php84, php85), or from
# PHP_83, PHP_84, PHP_85 when set. A leg whose binary is missing or reports
# another version fails the gate rather than being skipped.
set -euo pipefail

versions=("$@")
[ ${#versions[@]} -gt 0 ] || versions=(8.3 8.4 8.5)

root="$(git rev-parse --show-toplevel)"
composer="$(command -v composer)" || { echo "q-all-php: composer is not on PATH" >&2; exit 1; }
herd="$HOME/Library/Application Support/Herd/bin"
work="$(mktemp -d "${TMPDIR:-/tmp}/sdk-q.XXXXXX")"
trap 'rm -rf "$work"' EXIT

leg() {
  local version="$1" php="$2" dir="$work/php$1"
  mkdir -p "$dir"
  (cd "$root" && git ls-files -z | xargs -0 tar -cf -) | tar -xf - -C "$dir"
  cd "$dir"
  # Composer starts vendor/bin tools through `#!/usr/bin/env php`, so they run
  # on whichever php is first on PATH, not the one running Composer. A php
  # link to this leg's binary goes first.
  mkdir -p "$work/bin$version"
  ln -s "$php" "$work/bin$version/php"
  export PATH="$work/bin$version:$PATH"
  [ "$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')" = "$version" ] \
    || { echo "q-all-php: php on PATH is not $version" >&2; return 1; }
  # --no-scripts: the only install script installs the git hooks, which belong
  # to the checkout, not this copy.
  "$php" "$composer" update --no-interaction --prefer-dist --no-progress --no-scripts
  "$php" "$composer" q
}

pids=()
for version in "${versions[@]}"; do
  short="${version/./}"
  override="PHP_$short"
  php="${!override:-$herd/php$short}"
  if [ ! -x "$php" ]; then
    echo "q-all-php: no PHP $version binary at $php; set $override" >&2
    exit 1
  fi
  actual="$("$php" -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
  if [ "$actual" != "$version" ]; then
    echo "q-all-php: $php is PHP $actual, not $version" >&2
    exit 1
  fi
  leg "$version" "$php" >"$work/$version.log" 2>&1 &
  pids+=("$!")
done

failed=()
for i in "${!versions[@]}"; do
  version="${versions[$i]}"
  if wait "${pids[$i]}"; then status=passed; else status=FAILED; failed+=("$version"); fi
  echo "===== PHP $version: $status ====="
  cat "$work/$version.log"
done

if [ ${#failed[@]} -gt 0 ]; then
  echo "q-all-php: composer q failed on PHP ${failed[*]}" >&2
  exit 1
fi
echo "q-all-php: composer q passed on PHP ${versions[*]}"
