# Lakeview PHP SDK

PHP SDK for the [Lakeview](https://withlakeview.com) `/api/v1` API, built on [Saloon v4](https://docs.saloon.dev). It covers every operation in the committed `openapi/v1.json`; a test fails if a spec operation has no request class.

## Installation

```bash
composer require lakeview/laravel-sdk
```

Requires PHP `^8.5` and Laravel 13. The Laravel service provider and `Lakeview` facade are auto-discovered.

## Configuration

```bash
php artisan vendor:publish --tag=lakeview-sdk-config
```

| Config key | Env var | Purpose |
|---|---|---|
| `base_url` | `LAKEVIEW_SDK_BASE_URL` | Defaults to `https://withlakeview.com/api/v1`. |
| `token` | `LAKEVIEW_SDK_TOKEN` | Sanctum token sent as a Bearer credential. Without it the API returns 401. |
| `webhook.secret` | `LAKEVIEW_SDK_WEBHOOK_SECRET` | Secret the `lakeview.webhook` middleware checks deliveries against. |

## Quick start

```php
use Lakeview\Sdk\Facades\Lakeview;

$video = Lakeview::videos()->get($videoId, include: ['renditions', 'assets']);

// Async mutations return an OperationData handle; wait() polls at the server's pace.
$operation = Lakeview::videos()->reprocess($videoId);
$terminal = Lakeview::operations()->wait($operation->id);

$result = Lakeview::uploads()->start(
    filePath: '/path/to/video.mp4',
    sourceMetadata: ['duration_seconds' => 612, 'resolution_width' => 1920, 'resolution_height' => 1080],
);
$video = $result->video; // null if the upload was paused
```

`resources/boost/skills/lakeview-sdk/SKILL.md` documents the full surface.

## Errors and retries

Resource methods throw a typed exception from `Lakeview\Sdk\Exceptions\`, one per API error code (`RateLimitedException`, `ValidationFailedException`, ...), all extending `LakeviewRequestException`. Each exposes `errorCode`, `category`, `title`, `detail`, `remediation`, `retryable`, `retryAfterSeconds` and `docsUrl`; `category` and `retryable` are the server's. A successful response that leaves out a field the API always sends throws `Lakeview\Sdk\Exceptions\MissingFieldException`, also a `LakeviewRequestException`, with `field` naming it and `retryable` false: the request may have succeeded on the server, so read the resource again before repeating a write. A DTO you build yourself with `fromJsonApi()` or `fromArray()` throws `Lakeview\Sdk\Exceptions\MissingWireFieldException` instead. A list whose paging would never finish (an empty or repeated `meta.next_cursor`, or a page with no items before `meta.last_page`) throws `Lakeview\Sdk\Exceptions\ListPagingException`, also a `LakeviewRequestException` with `retryable` false. When `meta.total` drops while a page-numbered list is read, the SDK reads the list again from page 1, up to three reads in all. If the total still drops on the third, or once the list grows past twice page 1's `last_page`, it throws `ListPagingException` with `retryable` true: a later read can see the list whole. The connector does not retry it; call the list again yourself. A page-numbered list that grows is not read again: an item it repeats appears once, where and as it was last read. In a page-numbered list, items added and deleted between the same two pages can leave `meta.total` level or higher, and a reorder between pages (a renamed folder) leaves it level; either can then hide an item or put one out of order without an error.

Retryable errors are retried by the connector at the server's requested delay (capped at 300s); only the last failure is thrown. Every mutating request sends one idempotency key for all its attempts, so a retry never applies twice.

## Webhook verification

Lakeview signs each webhook with HMAC-SHA256 over the raw body in a `Signature` header. Apply the `lakeview.webhook` middleware to the receiving route:

```php
Route::post('/webhooks/lakeview', HandleLakeviewWebhook::class)
    ->middleware('lakeview.webhook');
```

It returns 403 when the header is missing, the secret is unset, or the digest does not match. A rotated secret takes effect on the next request. To rotate without rejecting deliveries already queued under the old secret, set `webhook.secret` to `['new', 'old']` and drop the old one once those retries drain.

## Testing your app

To fake Lakeview responses with `Saloon::fake()`, require the plugin yourself; the SDK does not ship it at runtime:

```bash
composer require saloonphp/laravel-plugin --dev
```

Every concrete class is `final` except `Lakeview` and the resource classes, which stay open so a test can mock them with Mockery.

## Releasing

Maintainers release from a clean checkout of `main` with `scripts/release.sh` (`-n` for a dry run): it opens the release-please PR, signs off a release-only diff, merges it and tags the release. No GitHub Actions run.

## License

MIT.
