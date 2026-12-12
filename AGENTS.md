# lakeview/laravel-sdk

PHP SDK for Lakeview's `/api/v1`, built on Saloon v4. `openapi/v1.json` is a copy of Lakeview's spec; `composer sync-spec` refreshes it from `../lakeview` origin/main (the pre-push gate fails while the copy differs), and the arch tests fail when a spec operation or field has no request or DTO.

`conformance/` and `names.json` are copies from the SDK hub, which every Lakeview SDK shares: behaviour cases as JSON, and the resource and method name of every operation. `tests/Feature/ConformanceTest.php` runs the cases against this SDK. Change them in the hub and copy them here with its `sync.sh`; never edit the copies.

## Checks

- `composer q` runs everything: Rector and Pint in check mode, PHPStan on `src/`, and Pest without the `live` group.
- `composer lint` applies Rector and Pint.
- `composer install` installs the lefthook hooks: Pint and Rector on staged files before a commit, a conventional subject on commit, and before a push `scripts/sync-spec.sh --check` (the spec copy matches lakeview origin/main), then `scripts/q-all-php.sh` (`composer q` on PHP 8.5 from Herd, on a fresh resolve) followed by `scripts/signoff-after-push.sh`, which posts the signoff/tests and signoff/lint statuses once the pushed commit lands.

## Rules

- Coding standards: `.ai/rules/app.md` (`src/**`), `.ai/rules/tests.md` (`tests/**`), `.ai/rules/comments.md` (`src/**`, `tests/**`, `scripts/**`, `config/**`), `.ai/rules/domain-language.md` (`src/**`, `tests/**`).
- Every public class and method is used by outside callers (Shorelive and clients). A change that breaks a caller is `feat!`.
- Commit types follow release-please: any type with a visible changelog section in `release-please-config.json` (`feat:`, `fix:`, `perf:`, `revert:`, `refactor:`, `docs:`) cuts a release, and `scripts/release.sh`, run from a clean checkout of main, opens its release PR, signs it when the diff is only `CHANGELOG.md` and `.release-please-manifest.json`, merges it and tags the release. No GitHub Actions run: every check is in the pre-push gate. Cleanup that must not release is `chore:`, `test:`, `build:`, `ci:` or `style:`.
- `resources/boost/` ships to consumers' Laravel Boost; keep it accurate when the public API changes.
- Never cite a document by section number. Say the rule in plain words, or quote it.

## Agent skills

### Issue tracker

Issues and specs live in GitHub Issues on `withlakeview/lakeview-php-sdk`, managed with the `gh` CLI. To create, label, link or close issues, see `docs/agents/issue-tracker.md`.

- A `ready-for-agent` ticket is self-contained: build from its body, lakeview's `GLOSSARY.md` and the code.
- Size each ticket for one `/implement` session.
- A ticket names what a caller of the SDK sees and does with terms from lakeview's `GLOSSARY.md`; a word that is not there is added there as a term when the ticket is written, not left for the build to choose.

### Triage labels

Default vocabulary: `needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, `wontfix`. See `docs/agents/triage-labels.md`.

### Domain docs

This repo has no glossary of its own. Lakeview owns the vocabulary, so the terms are in `GLOSSARY.md` at the root of the lakeview repo (`../lakeview/GLOSSARY.md` beside this checkout). When a term is missing there, see `docs/agents/domain.md`.
