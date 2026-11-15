# lakeview/laravel-sdk

PHP SDK for Lakeview's `/api/v1`, built on Saloon v4. `openapi/v1.json` is a copy of Lakeview's spec; `composer sync-spec` refreshes it from `../lakeview` origin/main (the pre-push gate fails while the copy differs), and the arch tests fail when a spec operation or field has no request or DTO.

## Checks

- `composer q` runs everything: Rector and Pint in check mode, PHPStan on `src/`, and Pest without the `live` group.
- `composer lint` applies Rector and Pint.
- `composer install` installs the lefthook hooks: Pint and Rector on staged files before a commit, a conventional subject on commit, and before a push `scripts/sync-spec.sh --check` (the spec copy matches lakeview origin/main), then `scripts/q-all-php.sh` (`composer q` on PHP 8.3, 8.4 and 8.5 from Herd, each on a fresh resolve) followed by `scripts/signoff-after-push.sh`, which posts the signoff/tests and signoff/lint statuses once the pushed commit lands.

## Rules

- Coding standards: `.ai/rules/app.md` (`src/**`), `.ai/rules/tests.md` (`tests/**`), `.ai/rules/domain-language.md` (both).
- Every public class and method is used by outside callers (Shorelive and clients). A change that breaks a caller is `feat!`.
- Commit types follow release-please: any type with a visible changelog section in `release-please-config.json` (`feat:`, `fix:`, `perf:`, `revert:`, `refactor:`, `docs:`) cuts a release, and its release PR merges itself once its checks pass (`release-signoff.yml` signs a diff of only `CHANGELOG.md` and `.release-please-manifest.json`). Cleanup that must not release is `chore:`, `test:`, `build:`, `ci:` or `style:`.
- `resources/boost/` ships to consumers' Laravel Boost; keep it accurate when the public API changes.
- Never cite a document by section number. Say the rule in plain words, or quote it.
