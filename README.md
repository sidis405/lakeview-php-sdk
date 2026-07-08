# Lakeview PHP SDK

Hand-written PHP SDK for the frozen [Lakeview](https://withlakeview.com) `/api/v1` surface, built on [Saloon v4](https://docs.saloon.dev). Laravel-first: a service provider binds the client as a singleton, exposes a `Lakeview` facade, and registers the webhook-verification middleware automatically.

Composer package: `lakeview/laravel-sdk` (MIT).

The SDK covers all 50 operations of the frozen v1 contract across 12 resource groupings (Videos, Uploads, Operations, Exports, Live Streams, Webhook Endpoints, Account, API Tokens, Assets, Renditions, Imports, Search). Coverage is enforced by a test that diffs every Saloon `Request` class against the committed `openapi/v1.json` snapshot, so the SDK cannot silently drift behind the contract.

## Installation

```bash
composer require lakeview/laravel-sdk
```

Requires PHP `^8.3`. The Laravel service provider and `Lakeview` facade are auto-discovered.

## Configuration

Publish the config file:

```bash
php artisan vendor:publish --tag=lakeview-sdk-config
```

`config/lakeview-sdk.php` reads four keys, each backed by an environment variable:

| Config key | Env var | Purpose |
|---|---|---|
| `base_url` | `LAKEVIEW_SDK_BASE_URL` | Versioned base URL every request resolves against. Defaults to `https://withlakeview.com/api/v1`. |
| `token` | `LAKEVIEW_SDK_TOKEN` | Sanctum personal access token sent as a Bearer credential. Left null, requests go out unauthenticated and the API returns 401. |
| `retry.tries` / `retry.interval` | `LAKEVIEW_SDK_RETRY_TRIES` / `LAKEVIEW_SDK_RETRY_INTERVAL` | Retry count and base backoff interval (ms) for transient failures (transport faults, 429, 5xx). |
| `webhook.secret` | `LAKEVIEW_SDK_WEBHOOK_SECRET` | Signing secret the `lakeview.webhook` middleware checks inbound deliveries against. |

```dotenv
LAKEVIEW_SDK_BASE_URL=https://withlakeview.com/api/v1
LAKEVIEW_SDK_TOKEN=your-sanctum-token
LAKEVIEW_SDK_RETRY_TRIES=3
LAKEVIEW_SDK_RETRY_INTERVAL=250
LAKEVIEW_SDK_WEBHOOK_SECRET=your-webhook-signing-secret
```

## Quick start

Every resource grouping is reached through the `Lakeview` facade (or an injected `Lakeview\Sdk\Lakeview` instance) — no manual connector construction.

```php
use Lakeview\Sdk\Facades\Lakeview;

// Read: returns a flat, read-only DTO.
$video = Lakeview::videos()->get($videoId, include: ['renditions', 'assets']);

// Async mutation: returns an OperationData handle immediately; drive it to completion.
$operation = Lakeview::videos()->reprocess($videoId);
$terminal = Lakeview::operations()->wait($operation->id); // blocks until failed/cancelled/succeeded

// Upload: create session, PUT parts, finalize — driven end to end from a file path.
$result = Lakeview::uploads()->start(
    filePath: '/path/to/video.mp4',
    sourceMetadata: ['duration_seconds' => 612, 'resolution_width' => 1920, 'resolution_height' => 1080],
);
$video = $result->video; // null if the upload was paused mid-flight
```

See `resources/boost/skills/lakeview-sdk/SKILL.md` for the full surface (upload pause/resume, cost dry-runs, operation polling internals, all 12 resources).

## Error handling

Every failed `/api/v1` response maps to a typed exception under `Lakeview\Sdk\Exceptions\` — one per API error code (`RateLimitedException`, `StorageQuotaExceededException`, `ValidationFailedException`, and so on), all extending `LakeviewRequestException`. Each carries agent-grade members: `errorCode`, `category`, `title`, `detail`, `remediation`, `retryable`, `retryAfterSeconds`, `docsUrl`.

How you catch the typed exception depends on how you called the API:

- **Resource helpers** (`Lakeview::videos()->get()`, `Lakeview::uploads()->start()`, etc.) call Saloon's `dtoOrFail()` internally, which wraps every failure in a plain `\LogicException`. The typed exception rides as `getPrevious()`:

  ```php
  try {
      $video = Lakeview::videos()->get($videoId);
  } catch (\LogicException $e) {
      $typed = $e->getPrevious();

      if ($typed instanceof RateLimitedException) {
          sleep($typed->retryAfterSeconds ?? 60);
      }
  }
  ```

- **Raw connector sends** followed by `$response->throw()` throw the typed exception directly, with no wrapper to unwrap.

Retryable errors (`retryable === true`) are retried automatically by the connector, honoring the server's requested delay; only the final failure after all attempts raises an exception.

## Webhook verification

Lakeview signs every outbound webhook with HMAC-SHA256 over the raw request body and sends the digest in a `Signature` header. The SDK ships a Laravel middleware so consumers never hand-roll that validation.

Configure your signing secret (the value shown when you create or rotate the webhook endpoint):

```dotenv
LAKEVIEW_SDK_WEBHOOK_SECRET=whsec_your_endpoint_secret
```

Apply the `lakeview.webhook` middleware alias to the route that receives Lakeview webhooks:

```php
Route::post('/webhooks/lakeview', HandleLakeviewWebhook::class)
    ->middleware('lakeview.webhook');
```

The middleware recomputes the expected signature under the configured secret, compares it with `hash_equals` (constant time), and aborts with `403` when the `Signature` header is missing, the secret is unset, or the digest does not match. Rotating `LAKEVIEW_SDK_WEBHOOK_SECRET` takes effect on the next request, so signatures produced under the previous secret stop being accepted immediately.

## Testing

The SDK's own test suite gates two things against the committed `openapi/v1.json` snapshot: that every operation in the frozen v1 contract has a matching Saloon `Request` class resolving to the same HTTP method and path, and that field-level DTO hydration matches the schema. This is what lets the SDK claim full v1 coverage above.

`saloonphp/laravel-plugin` (which provides `Saloon::fake()`) is a dev-only dependency of this package, used only to test the SDK itself — it is not a runtime dependency your app inherits. If you want to fake Lakeview responses in your own application's tests, `require` it yourself:

```bash
composer require saloonphp/laravel-plugin --dev
```

## License

MIT.
