# Architecture

Hand-written PHP SDK for the frozen Lakeview `/api/v1` surface, built on Saloon v4,
Laravel-first. The design goal is to be boring: one class per contract concept, no
speculative extension points, and drift gates instead of code generation.

## System context — the three-repo topology

| Repo | Role |
|---|---|
| `lakeview` | The Laravel monolith. Owns the API implementation and the **source of truth** for the contract: the Scramble-generated `openapi/v1.json`, kept honest there by a spec-drift test and an oasdiff gate that forbids v1 breaking changes. v1 only grows additively. |
| `lakeview-workers` | Sibling worker fleet consuming the same contract. |
| `lakeview-php-sdk` | This repo. Ships a committed **snapshot** of the spec at `openapi/v1.json`, refreshed via `composer sync-spec` (copies from the sibling monolith checkout). Never hand-edit the snapshot — regenerate it at its source and re-sync. |

Two conformance gates turn contract drift into red CI instead of silent breakage:

- `tests/Feature/SpecConformanceArchTest.php` — every spec operation has exactly one
  Saloon Request class with the right method/path (bidirectional, collision-checked).
- `tests/Feature/DtoSpecConformanceArchTest.php` — every DTO's constructor parameters
  match its schema's attribute keys, both directions, with documented exclusions.
- `tests/Feature/FixtureSchemaConformanceTest.php` — canonical fixtures for the most
  drift-prone shapes validate against the spec schemas before hydrating DTOs.

These gates are the boundary enforcement for this repo (deliberately no deptrac —
the module count doesn't justify it).

## Module map

| Module | Purpose |
|---|---|
| `LakeviewConnector` | The single transport boundary: versioned base URL, Bearer token, JSON:API media type, retry posture (3 tries, exponential backoff, server `Retry-After`/`meta.retry_after_seconds` honored through the `Sleeper` seam, clamped to 300s). Failed responses are returned, not thrown; `getRequestException` maps to the typed taxonomy when the caller opts into throwing. |
| `Lakeview` + `Facades\Lakeview` + `LakeviewSdkServiceProvider` | Standard Laravel package wiring: config-driven singleton, facade, `lakeview.webhook` middleware alias. |
| `Resources/*` (12) | Named entry points per contract area; thin fan-out to Request classes. `UploadsResource`/`ExportsResource` also orchestrate multi-step flows. |
| `Requests/*` (51) | One Saloon Request per spec operation (plus one declared twin: upload create / dry-run preview share `POST /uploads`). Each pins its `operationId`. |
| `Data/*` | Flat readonly projections of the JSON:API envelopes, hand-written `fromJsonApi()` hydration, `SerializesToArray` for array output. Hand-written beats codegen here: 50 operations, and the envelope flattening is the SDK's main ergonomic value. |
| `Exceptions/*` | Typed taxonomy mirroring the contract exactly: one final class per error `code` (18), one abstract base per `meta.category` (7), `UnknownApiException` fallback. `ApiExceptionFactory` guarantees a caller never sees an untyped error, even on malformed bodies. |
| `Operations/Operation` | The async handle over the contract's Operation model (`queued/running` transient, `succeeded/failed/cancelled` terminal). `wait()` polls at the server's `poll_after_seconds` pace, clamped, bounded by `maxPolls`. |
| `Upload/MultipartUploader` | Multipart lifecycle: windowed streams (never the whole file in memory), ETag manifest, resume-only-missing-parts, transient-only retry with capped backoff. |
| `Export/ExportDownloader` | Manifest-driven download: per-object progress, presigned-URL expiry re-fetch with a bounded budget, path-traversal defense on manifest keys. |
| `Http/*` | `StorageGetSender`/`StoragePutSender` seams with Guzzle implementations (direct-to-storage transfers live outside the Saloon connector), plus the webhook HMAC middleware. |
| `Retry/Sleeper` | The one wait seam. Every sleep in the SDK goes through it so tests record schedules instead of burning wall-clock, and consumers can substitute their own pacing. |

## Load-bearing flows

**Read**: `Lakeview::videos()->get($id)` → connector → Request → `dtoOrFail()` →
flat DTO. On 4xx/5xx, `dtoOrFail()` throws `\LogicException` whose `getPrevious()`
is the typed exception; `$response->throw()` on raw sends throws the typed
exception directly.

**Async mutation**: `reprocess()`-style calls return `OperationData` (202); wrap in
`Operation::fromData()` or use `operations()->get($id)` and `->wait()` — polling
honors server pacing, failure surfaces as `OperationFailedException`.

**Upload**: create session (idempotency-keyed, optional dry-run cost preview) →
`MultipartUploader` PUTs windows against presigned URLs through the storage seam →
finalize with the ETag manifest → Operation handle for processing.

**Export**: create (async) → poll `/exports/{id}` (carries `meta.manifest`, which is
why `ExportsResource` has its own poll loop rather than reusing `Operation::wait()`
— a deliberate, documented duplication) → `ExportDownloader` fetches objects,
re-fetching the manifest when presigned URLs expire.

**Webhook intake (consumer-side)**: `lakeview.webhook` middleware recomputes
HMAC-SHA256 over the raw body against `LAKEVIEW_SDK_WEBHOOK_SECRET`, compares with
`hash_equals`, fails closed on missing secret or header.

## Invariants that must survive refactors

- Every request path/method and every DTO field set is gated against the spec
  snapshot; extend the gates, never weaken them.
- Every mutating request carries an idempotency key minted once per Request
  instance (same key on retry); GETs never do. Enforced by `IdempotencyArchTest`.
- No server-controlled input can cause an unbounded sleep or loop: retry delay
  clamp, poll delay clamp, `maxPolls`, per-object re-fetch budget, capped backoff.
- Presigned URLs are credentials: redirects disabled on storage senders, query
  strings scrubbed from error messages.
- A failed API response never surfaces as an untyped error.

## Decision index

| Decision | Rationale |
|---|---|
| Hand-written SDK + drift gates, no codegen | 50 operations; generators do JSON:API flattening badly; the gates give the drift protection codegen would. |
| Failed responses returned, thrown only on opt-in | The consumer owns the error envelope; agent callers branch on typed members. |
| Exception-per-code + base-per-category | Mirrors the contract's error taxonomy; catch narrow or by category. |
| `ExportsResource` poll loop duplicates `Operation::wait()` | The export endpoint carries `meta.manifest` the generic handle would discard; two poll shapes on a frozen API don't justify an abstraction. |
| Storage senders are custom seams, not PSR-18 injection | They own domain error classification (blank ETag, Content-Length truncation, 403-expiry) and give orchestration tests a byte-level fake. |
| `PaginatedCollection` carries no pagination fields | The frozen v1 defines none; reintroduce when the contract actually grows them. |
| Dependencies: saloon + guzzle + illuminate/* only | Everything src/ imports is declared; nothing more. spatie/laravel-data was dropped once it was providing only a base class. |
