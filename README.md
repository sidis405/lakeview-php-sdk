# Lakeview PHP SDK

The Lakeview PHP SDK is a typed client for the [Lakeview](https://withlakeview.com) API, for Laravel. It covers every operation in the API: videos, uploads, operations, live streams, screenings, exports, webhooks and the rest. You pass a file path or an id and get back read-only data objects. It sends your API token, adds an idempotency key to every write, retries what is safe to retry, and turns each API error into its own exception class.

## Requirements

- PHP 8.5 or newer
- Laravel 13
- A Lakeview API token, made in the Lakeview dashboard, with the abilities your calls need

## Install

The SDK is on [Packagist](https://packagist.org/packages/lakeview/laravel-sdk) as `lakeview/laravel-sdk`.

```sh
composer require lakeview/laravel-sdk
php artisan vendor:publish --tag=lakeview-sdk-config
```

Laravel finds the service provider and the `Lakeview` facade by itself. Then put these in `.env`:

```env
LAKEVIEW_SDK_TOKEN=<your API token>
LAKEVIEW_SDK_WEBHOOK_SECRET=<a webhook endpoint's signing secret>
```

| Config key | Env var | Purpose |
|---|---|---|
| `base_url` | `LAKEVIEW_SDK_BASE_URL` | The API address, version included. Defaults to `https://withlakeview.com/api/v1`. |
| `token` | `LAKEVIEW_SDK_TOKEN` | Your API token, sent as a bearer token. Without it the API answers 401. |
| `webhook.secret` | `LAKEVIEW_SDK_WEBHOOK_SECRET` | The secret the `lakeview.webhook` middleware checks deliveries against. |

No account yet? `php artisan lakeview:test-account` gets a key for a 12-hour test account and writes it to `.env` as `LAKEVIEW_SDK_TOKEN`. Its Videos carry a TEST mark and play only in embeds on localhost. Open the claim link it prints to keep the account as a Free Team; otherwise it is deleted with its Videos after 12 hours.

## Quick start

Use the `Lakeview` facade, or inject `Lakeview\Sdk\Lakeview`; they are the same.

```php
use Lakeview\Sdk\Facades\Lakeview;

// Upload a file. The SDK splits it into parts and finishes the upload.
$result = Lakeview::uploads()->start(filePath: storage_path('app/intro.mp4'));
$video = $result->video; // null only when you paused the upload

// Read it back, with its renditions and assets.
$video = Lakeview::videos()->get($video->id, include: ['renditions', 'assets']);
echo $video->title.' '.$video->status.PHP_EOL;

// List every video. list() reads every page.
foreach (Lakeview::videos()->list() as $video) {
    echo $video->id.' '.$video->title.PHP_EOL;
}
```

Each answer is a read-only object (`VideoData`, `LiveStreamData`, `OperationData`, ...) with public properties in camelCase, such as `$video->createdAt`.

## Guide

Each part of the API has its own entry point on the facade: `videos()`, `uploads()`, `imports()`, `operations()`, `folders()`, `search()`, `liveStreams()`, `screenings()`, `exports()`, `webhookEndpoints()`, `stats()`, `team()`, `apiTokens()`, `assets()`, `audioTracks()`, `renditions()`, `fieldSchemas()` and `capabilities()`.

### Uploads

`uploads()->start()` takes an `$onProgress` closure, called with an `UploadProgress` after each part (`bytesUploaded`, `totalBytes`). Return `false` from it to pause; continue later with `uploads()->resume($uploadSessionId, $filePath)`. `uploads()->preview($filePath)` tells you whether a file fits your quota and what it will cost, without uploading anything.

### Operations

Slow changes, such as reprocessing a video, return an `OperationData`. `operations()->wait()` polls it at the pace the server asks for and returns once it has succeeded:

```php
$operation = Lakeview::videos()->reprocess($videoId);
$done = Lakeview::operations()->wait($operation->id);
```

It throws `OperationFailedException` when the operation ends `failed` or `cancelled`, and `OperationTimedOutException` when it is still running after its last poll.

### Live streams

`liveStreams()->reserve(['title' => 'Town hall'])` returns a `LiveStreamData` with `ingestServerUrl` and `ingestStreamKey` for your encoder. Only this response carries them, so store them. `goLive()`, `end()` and `playback()` take the stream's id.

### Exports

`exports()->library($destinationDir)` asks Lakeview for an export of the whole library, waits for it, and downloads every file into the folder. `exports()->video($videoId, $destinationDir)` does the same for one video. Pass `tiers: ['renditions']` to include the encoded renditions.

### Webhooks

Lakeview signs each webhook with HMAC-SHA256 over the raw body, in a `Signature` header. Put the `lakeview.webhook` middleware on the receiving route. Lakeview posts without a CSRF token, so leave the route's path out of CSRF checks (`$middleware->validateCsrfTokens(except: ['webhooks/lakeview'])` in `bootstrap/app.php`), or Laravel answers 419:

```php
Route::post('/webhooks/lakeview', HandleLakeviewWebhook::class)
    ->middleware('lakeview.webhook');
```

It answers 403 when the header is missing, the secret is unset, or the signature does not match. The signature covers only the body, so a delivery sent twice passes both times: make your handler ignore an event it has already handled. To rotate the secret without refusing deliveries already queued under the old one, set `webhook.secret` to `['new', 'old']` in `config/lakeview-sdk.php`, and remove the old one once those deliveries stop.

### Testing your app

To fake Lakeview responses with `Saloon::fake()`, require the Saloon Laravel plugin in your app; the SDK does not ship it:

```sh
composer require saloonphp/laravel-plugin --dev
```

`Lakeview` and the resource classes are not `final`, so a test can also mock them with Mockery.

## Errors and retries

Each API error code has its own exception in `Lakeview\Sdk\Exceptions\` (`RateLimitedException`, `ValidationFailedException`, `FeatureNotOnPlanException`, ...). All of them extend `LakeviewRequestException`, which carries the server's `errorCode`, `category`, `title`, `detail`, `remediation`, `retryable`, `retryAfterSeconds` and `docsUrl`.

A few exceptions are not about an API answer and extend PHP's `RuntimeException` instead: `OperationFailedException` and `OperationTimedOutException` from `wait()`, and the export and storage exceptions (`ExportManifestMissingException`, `UnsafeExportKeyException`, `StorageGetException`, `StoragePutException`).

The SDK retries an error the server marks as retryable (a 429 or a 5xx when the server says nothing), up to 3 tries in all, waiting as long as the server asks, at most 300 seconds. Only the last failure is thrown. A request that never gets an answer (Lakeview unreachable, a timeout) is tried 3 times too, and then throws Saloon's `FatalRequestException`, so catch that as well. Every write sends one idempotency key for all its tries, so a retry never applies a change twice.

`MissingFieldException` means a successful response left out a field the API always sends. The request may still have succeeded on the server, so read the resource again before you repeat a write. `ListPagingException` means a list kept changing while it was read; when its `retryable` is true, call the list again.

## Versioning and support

Releases follow [Semantic Versioning](https://semver.org) and are listed in [CHANGELOG.md](CHANGELOG.md). While the version is 0.x, a breaking change raises the minor version (0.14 to 0.15), so `^0.14` takes fixes and new features without breaking changes. The SDK speaks version 1 of the Lakeview API.

Report a bug or ask a question in [GitHub issues](https://github.com/withlakeview/lakeview-php-sdk/issues). For your Lakeview account, write to support@withlakeview.com.

## Documentation

- PHP SDK guide: [withlakeview.com/docs/guides/php-sdk](https://withlakeview.com/docs/guides/php-sdk)
- API reference: [withlakeview.com/docs/api](https://withlakeview.com/docs/api)
- All docs: [withlakeview.com/docs](https://withlakeview.com/docs)

The package also ships a [Laravel Boost](https://laravel.com/docs/boost) skill that describes the whole SDK, in `resources/boost/skills/lakeview-sdk/SKILL.md`.

## Development

```sh
composer install
composer q         # lint, static analysis and tests
```

`composer install` also installs the maintainers' git hooks. Their pre-push check compares the API spec with Lakeview's own copy, which outside contributors don't have: run `composer q` yourself (it needs [ripgrep](https://github.com/BurntSushi/ripgrep)), and push with `LEFTHOOK=0` set.

## Licence

MIT. See [LICENSE](LICENSE).
