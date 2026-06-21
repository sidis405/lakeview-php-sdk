<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\ExportManifestData;
use Lakeview\Sdk\Exceptions\OperationFailedException;
use Lakeview\Sdk\Exceptions\OperationTimedOutException;
use Lakeview\Sdk\Exceptions\UnexpectedOperationStatusException;
use Lakeview\Sdk\Export\ExportDownloader;
use Lakeview\Sdk\Export\ExportDownloadOutcome;
use Lakeview\Sdk\Export\ExportDownloadProgress;
use Lakeview\Sdk\Export\UnsafeExportKeyException;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Http\GuzzleStorageGetSender;
use Lakeview\Sdk\Http\StorageGetException;
use Lakeview\Sdk\Http\StorageGetSender;
use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Requests\Exports\CreateExportRequest;
use Lakeview\Sdk\Requests\Exports\ExportVideoRequest;
use Lakeview\Sdk\Requests\Exports\GetExportRequest;
use Lakeview\Sdk\Resources\ExportsResource;
use Lakeview\Sdk\Retry\RecordingSleeper;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

// ---------------------------------------------------------------------------
// Test doubles
// ---------------------------------------------------------------------------

/**
 * An in-memory StorageGetSender. Records each successful download (url,
 * destinationPath, bytes) and writes a deterministic content string to the
 * destination file so assertions can verify the file exists on disk. Can be
 * scripted to throw a {@see StorageGetException} a set number of times per URL,
 * which exercises the re-fetch-on-expiry and transient-retry paths.
 */
class FakeStorageGetSender implements StorageGetSender
{
    /** @var list<array{url: string, destinationPath: string, bytes: int}> */
    public array $calls = [];

    public int $attempts = 0;

    /**
     * @param  array<string, int>  $failuresByUrl  Remaining failures to throw, keyed by URL.
     * @param  int|null  $failureStatus  HTTP status carried by each thrown failure (403 = expired; null = transport fault).
     */
    public function __construct(
        private array $failuresByUrl = [],
        private readonly ?int $failureStatus = 403,
    ) {}

    public function download(string $url, string $destinationPath): int
    {
        $this->attempts++;

        if (($this->failuresByUrl[$url] ?? 0) > 0) {
            $this->failuresByUrl[$url]--;

            throw new StorageGetException('scripted storage failure', status: $this->failureStatus);
        }

        $dir = dirname($destinationPath);

        if (! is_dir($dir)) {
            mkdir($dir, 0755, recursive: true);
        }

        $content = "content-for:{$url}";
        file_put_contents($destinationPath, $content);
        $bytes = strlen($content);

        $this->calls[] = ['url' => $url, 'destinationPath' => $destinationPath, 'bytes' => $bytes];

        return $bytes;
    }
}

// ---------------------------------------------------------------------------
// Fixture builders
// ---------------------------------------------------------------------------

/**
 * Build the plain manifest wire body (the whole response body from
 * `GET /videos/{id}/export` or the `meta.manifest` in `GET /exports/{id}`).
 *
 * @param  list<array{key: string, url: string, kind?: string, video_id?: string}>  $objectSpecs
 */
function exportManifestBody(array $objectSpecs, string $scope = 'video', int $expiresIn = 3600): array
{
    return [
        'export' => [
            'scope' => $scope,
            'tiers' => [],
            'expires_in_seconds' => $expiresIn,
        ],
        'counts' => [
            'videos' => 1,
            'objects' => count($objectSpecs),
        ],
        'videos' => [
            ['id' => 'vid-1', 'title' => 'clip.mp4', 'description' => null],
        ],
        'objects' => array_map(static fn (array $s): array => [
            'video_id' => $s['video_id'] ?? 'vid-1',
            'kind' => $s['kind'] ?? 'source',
            'type' => null,
            'language' => null,
            'key' => $s['key'],
            'url' => $s['url'],
        ], $objectSpecs),
    ];
}

/**
 * Build a `GET /exports/{id}` response envelope with the given status and
 * an optional manifest in `meta.manifest`.
 *
 * @param  array<string, mixed>|null  $manifest  Wire manifest body or null while running.
 * @param  string|array{class?: string|null, reason?: string|null}|null  $error  /exports/{id} sends error as a plain string; /operations/{id} sends {class, reason}.
 */
function exportPollEnvelope(
    string $status,
    ?array $manifest = null,
    ?int $pollAfter = 2,
    string $id = 'exp-1',
    string|array|null $error = null,
): array {
    return [
        'data' => [
            'id' => $id,
            'type' => 'operations',
            'attributes' => [
                'type' => 'export',
                'status' => $status,
                'progress' => ['percentage' => 0, 'stages' => []],
                'result' => null,
                'error' => $error,
                'poll_after_seconds' => $pollAfter,
            ],
        ],
        'meta' => [
            'poll_after_seconds' => $pollAfter,
            'manifest' => $manifest,
        ],
    ];
}

/**
 * Build a `POST /exports` 202 response (initial queued Operation, no manifest).
 */
function createExportEnvelope(string $id = 'exp-1'): array
{
    return [
        'data' => [
            'id' => $id,
            'type' => 'operations',
            'attributes' => [
                'type' => 'export',
                'status' => 'queued',
                'progress' => ['percentage' => 0, 'stages' => []],
                'result' => null,
                'error' => null,
                'poll_after_seconds' => null,
            ],
        ],
        'meta' => [
            'poll_after_seconds' => 2,
            'manifest' => null,
        ],
    ];
}

/**
 * Build a resource wired with a FakeStorageGetSender and a no-op or recording
 * sleeper, so tests never block on real wall-clock waits.
 */
function exportsResourceWith(FakeStorageGetSender $sender, ?RecordingSleeper $sleeper = null): ExportsResource
{
    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');

    $downloader = new ExportDownloader(
        sender: $sender,
        sleeper: static fn (int $ms) => null,
    );

    return new ExportsResource($connector, $sender, $downloader, $sleeper ?? new RecordingSleeper);
}

/**
 * Create a temporary directory that is cleaned up on shutdown.
 */
function tempDestDir(): string
{
    $dir = sys_get_temp_dir().'/lkv-export-'.bin2hex(random_bytes(6));
    mkdir($dir, 0755);
    register_shutdown_function(static function () use ($dir): void {
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($it as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        @rmdir($dir);
    });

    return $dir;
}

// ---------------------------------------------------------------------------
// AC1 — single-video manifest fetch and local assembly
// ---------------------------------------------------------------------------

it('manifestForVideo fetches the manifest without downloading any objects', function (): void {
    $manifest = exportManifestBody([
        ['key' => 'users/u1/videos/v1/source.mp4', 'url' => 'https://storage.test/source.mp4'],
        ['key' => 'users/u1/videos/v1/poster.jpg', 'url' => 'https://storage.test/poster.jpg'],
    ]);

    Saloon::fake([MockResponse::make($manifest, 200)]);

    $sender = new FakeStorageGetSender;
    $result = exportsResourceWith($sender)->manifestForVideo('vid-1');

    expect($result)->toBeInstanceOf(ExportManifestData::class)
        ->and($result->scope)->toBe('video')
        ->and($result->objectCount)->toBe(2)
        ->and($result->objects[0]->key)->toBe('users/u1/videos/v1/source.mp4')
        ->and($sender->calls)->toBeEmpty(); // nothing downloaded

    Saloon::assertSent(ExportVideoRequest::class);
});

it('video() downloads all objects to their correct local paths', function (): void {
    $destDir = tempDestDir();

    $manifest = exportManifestBody([
        ['key' => 'users/u1/videos/v1/source.mp4', 'url' => 'https://storage.test/source.mp4'],
        ['key' => 'users/u1/videos/v1/poster.jpg', 'url' => 'https://storage.test/poster.jpg'],
    ]);

    Saloon::fake([MockResponse::make($manifest, 200)]);

    $sender = new FakeStorageGetSender;
    $outcome = exportsResourceWith($sender)->video('vid-1', $destDir);

    expect($outcome)->toBeInstanceOf(ExportDownloadOutcome::class)
        ->and($outcome->paused)->toBeFalse()
        ->and($outcome->downloadedKeys)->toBe([
            'users/u1/videos/v1/source.mp4',
            'users/u1/videos/v1/poster.jpg',
        ])
        ->and(file_exists($destDir.'/users/u1/videos/v1/source.mp4'))->toBeTrue()
        ->and(file_exists($destDir.'/users/u1/videos/v1/poster.jpg'))->toBeTrue();

    expect($sender->calls)->toHaveCount(2);
});

it('video() pauses after the current object when the progress callback returns false', function (): void {
    $destDir = tempDestDir();

    $manifest = exportManifestBody([
        ['key' => 'users/u1/v1/source.mp4', 'url' => 'https://storage.test/source.mp4'],
        ['key' => 'users/u1/v1/poster.jpg', 'url' => 'https://storage.test/poster.jpg'],
    ]);

    Saloon::fake([MockResponse::make($manifest, 200)]);

    $sender = new FakeStorageGetSender;
    $outcome = exportsResourceWith($sender)->video(
        'vid-1',
        $destDir,
        onProgress: static fn (ExportDownloadProgress $p) => false,
    );

    expect($outcome->paused)->toBeTrue()
        ->and($outcome->downloadedKeys)->toHaveCount(1)
        // Only the first object was downloaded before the pause.
        ->and($sender->calls)->toHaveCount(1);
});

it('video() fires progress with accumulating byte counts after each object', function (): void {
    $destDir = tempDestDir();

    $manifest = exportManifestBody([
        ['key' => 'k/a.mp4', 'url' => 'https://storage.test/a.mp4'],
        ['key' => 'k/b.mp4', 'url' => 'https://storage.test/b.mp4'],
    ]);

    Saloon::fake([MockResponse::make($manifest, 200)]);

    /** @var list<ExportDownloadProgress> $events */
    $events = [];

    exportsResourceWith(new FakeStorageGetSender)->video(
        'vid-1',
        $destDir,
        onProgress: function (ExportDownloadProgress $p) use (&$events): void {
            $events[] = $p;
        },
    );

    expect($events)->toHaveCount(2);

    expect($events[0]->objectsCompleted)->toBe(1)
        ->and($events[0]->totalObjects)->toBe(2)
        ->and($events[1]->objectsCompleted)->toBe(2)
        ->and($events[1]->totalObjects)->toBe(2)
        ->and($events[1]->bytesDownloaded)->toBeGreaterThan($events[0]->bytesDownloaded);
});

// ---------------------------------------------------------------------------
// AC2 — whole-library async export: Operation polling lifecycle
// ---------------------------------------------------------------------------

it('library() creates an export, polls until succeeded, then downloads the manifest', function (): void {
    $destDir = tempDestDir();
    $objects = [['key' => 'users/u1/videos/v1/source.mp4', 'url' => 'https://storage.test/source.mp4']];
    $manifest = exportManifestBody($objects, 'library');

    $sleeper = new RecordingSleeper;

    Saloon::fake([
        MockResponse::make(createExportEnvelope(), 202),                              // POST /exports
        MockResponse::make(exportPollEnvelope('running', null, pollAfter: 3), 200),  // GET /exports/exp-1
        MockResponse::make(exportPollEnvelope('succeeded', $manifest), 200),         // GET /exports/exp-1
    ]);

    $sender = new FakeStorageGetSender;
    $outcome = exportsResourceWith($sender, $sleeper)->library($destDir);

    expect($outcome->paused)->toBeFalse()
        ->and($outcome->downloadedKeys)->toBe(['users/u1/videos/v1/source.mp4']);

    Saloon::assertSent(CreateExportRequest::class);
    // 1 create + 2 polls (running then succeeded)
    Saloon::assertSentCount(3);

    // Slept after the running poll; not after the succeeded terminal.
    expect($sleeper->sleeps)->toBe([3]);
});

it('library() throws OperationFailedException when the export fails', function (): void {
    // The server sends attributes.error as a plain string on /exports/{id}.
    Saloon::fake([
        MockResponse::make(createExportEnvelope(), 202),
        MockResponse::make(exportPollEnvelope('failed', null, pollAfter: null, error: 'no objects to export'), 200),
    ]);

    $sender = new FakeStorageGetSender;

    try {
        exportsResourceWith($sender)->library(tempDestDir());
        expect(false)->toBeTrue('Expected OperationFailedException.');
    } catch (OperationFailedException $exception) {
        expect($exception->status)->toBe('failed')
            ->and($exception->errorReason)->toBe('no objects to export');
    }

    // Nothing was downloaded — the failure halted before the download phase.
    expect($sender->calls)->toBeEmpty();
});

it('library() throws OperationFailedException when the export is cancelled', function (): void {
    Saloon::fake([
        MockResponse::make(createExportEnvelope(), 202),
        MockResponse::make(exportPollEnvelope('cancelled'), 200),
    ]);

    expect(fn () => exportsResourceWith(new FakeStorageGetSender)->library(tempDestDir()))
        ->toThrow(OperationFailedException::class);
});

it('library() throws OperationTimedOutException when the export never reaches a terminal status', function (): void {
    Saloon::fake([
        MockResponse::make(createExportEnvelope(), 202),
        MockResponse::make(exportPollEnvelope('running', null, 1), 200),
        MockResponse::make(exportPollEnvelope('running', null, 1), 200),
        MockResponse::make(exportPollEnvelope('running', null, 1), 200),
    ]);

    $sleeper = new RecordingSleeper;

    try {
        exportsResourceWith(new FakeStorageGetSender, $sleeper)->library(tempDestDir(), maxPolls: 3);
        expect(false)->toBeTrue('Expected OperationTimedOutException.');
    } catch (OperationTimedOutException $exception) {
        expect($exception->operationId)->toBe('exp-1')
            ->and($exception->lastStatus)->toBe('running')
            ->and($exception->maxPolls)->toBe(3);
    }

    // Three polls consumed, two sleeps (no sleep after the last poll).
    Saloon::assertSentCount(4); // 1 create + 3 polls
    expect($sleeper->sleeps)->toBe([1, 1]);
});

// ---------------------------------------------------------------------------
// AC3 — re-fetch on expiry: video() and library() both paths
// ---------------------------------------------------------------------------

it('video() re-fetches the manifest when a presigned URL returns 403 and retries with the fresh URL', function (): void {
    $destDir = tempDestDir();

    $urlA = 'https://storage.test/source-expired.mp4';
    $urlAp = 'https://storage.test/source-fresh.mp4';
    $key = 'users/u1/v1/source.mp4';

    $manifestA = exportManifestBody([['key' => $key, 'url' => $urlA]]);
    $manifestAp = exportManifestBody([['key' => $key, 'url' => $urlAp]]);

    // First ExportVideoRequest returns URL A; the re-fetch returns URL A'.
    Saloon::fake([
        MockResponse::make($manifestA, 200),   // initial fetch
        MockResponse::make($manifestAp, 200),  // re-fetch on expiry
    ]);

    // The sender throws 403 exactly once on URL A, then succeeds on URL A'.
    $sender = new FakeStorageGetSender(failuresByUrl: [$urlA => 1]);
    $outcome = exportsResourceWith($sender)->video('vid-1', $destDir);

    // Two ExportVideoRequest calls: initial + re-fetch.
    Saloon::assertSentCount(2);

    expect($outcome->paused)->toBeFalse()
        ->and($outcome->downloadedKeys)->toBe([$key])
        ->and(file_exists($destDir.'/'.$key))->toBeTrue();

    // The successful download used the fresh URL.
    expect($sender->calls)->toHaveCount(1)
        ->and($sender->calls[0]['url'])->toBe($urlAp);

    // Total attempts: 1 failure (URL A) + 1 success (URL A') = 2.
    expect($sender->attempts)->toBe(2);
});

it('library() re-polls GET /exports/{id} when a presigned URL returns 403 and retries with the fresh URL', function (): void {
    $destDir = tempDestDir();

    $urlA = 'https://storage.test/source-expired.mp4';
    $urlAp = 'https://storage.test/source-fresh.mp4';
    $key = 'users/u1/v1/source.mp4';

    $manifestA = exportManifestBody([['key' => $key, 'url' => $urlA]], 'library');
    $manifestAp = exportManifestBody([['key' => $key, 'url' => $urlAp]], 'library');

    Saloon::fake([
        MockResponse::make(createExportEnvelope(), 202),                          // POST /exports
        MockResponse::make(exportPollEnvelope('succeeded', $manifestA), 200),    // poll: terminal, manifest A
        MockResponse::make(exportPollEnvelope('succeeded', $manifestAp), 200),   // re-fetch on 403
    ]);

    // The sender throws 403 once on URL A, then succeeds on URL A'.
    $sender = new FakeStorageGetSender(failuresByUrl: [$urlA => 1]);
    $outcome = exportsResourceWith($sender)->library($destDir);

    // 1 create + 1 poll + 1 re-fetch = 3 Saloon calls.
    Saloon::assertSentCount(3);

    expect($outcome->paused)->toBeFalse()
        ->and($outcome->downloadedKeys)->toBe([$key]);

    // The successful download used the fresh URL.
    expect($sender->calls[0]['url'])->toBe($urlAp);
});

it('video() exhausts re-fetch budget and surfaces the 403 when the server keeps returning expired URLs', function (): void {
    $destDir = tempDestDir();

    $urlA = 'https://storage.test/always-403.mp4';
    $key = 'users/u1/v1/source.mp4';

    $manifestA = exportManifestBody([['key' => $key, 'url' => $urlA]]);

    // Three responses: initial + 2 re-fetches (the MAX_REFETCHES_PER_OBJECT cap).
    Saloon::fake([
        MockResponse::make($manifestA, 200),
        MockResponse::make($manifestA, 200),
        MockResponse::make($manifestA, 200),
    ]);

    // Sender always throws 403 for this URL.
    $sender = new FakeStorageGetSender(failuresByUrl: [$urlA => 99]);

    expect(fn () => exportsResourceWith($sender)->video('vid-1', $destDir))
        ->toThrow(StorageGetException::class);
});

it('video() re-fetches carry fresh URLs for ALL remaining objects, not just the expired one', function (): void {
    $destDir = tempDestDir();

    $urlA1 = 'https://storage.test/a1-expired.mp4';
    $urlA2 = 'https://storage.test/a2.jpg';
    $urlA1p = 'https://storage.test/a1-fresh.mp4';
    $urlA2p = 'https://storage.test/a2-fresh.jpg';
    $key1 = 'users/u1/v1/source.mp4';
    $key2 = 'users/u1/v1/poster.jpg';

    $manifestA = exportManifestBody([
        ['key' => $key1, 'url' => $urlA1],
        ['key' => $key2, 'url' => $urlA2],
    ]);
    $manifestAp = exportManifestBody([
        ['key' => $key1, 'url' => $urlA1p],
        ['key' => $key2, 'url' => $urlA2p],
    ]);

    Saloon::fake([
        MockResponse::make($manifestA, 200),
        MockResponse::make($manifestAp, 200),
    ]);

    // 403 on the first object only.
    $sender = new FakeStorageGetSender(failuresByUrl: [$urlA1 => 1]);
    $outcome = exportsResourceWith($sender)->video('vid-1', $destDir);

    expect($outcome->downloadedKeys)->toBe([$key1, $key2]);

    // After the re-fetch the fresh URL is used for both objects.
    $usedUrls = array_column($sender->calls, 'url');
    expect($usedUrls)->toBe([$urlA1p, $urlA2p]);
});

// ---------------------------------------------------------------------------
// AC4 — tiers: query params and create body
// ---------------------------------------------------------------------------

it('sends ?tiers=renditions,assets when tiers are specified for video()', function (): void {
    $destDir = tempDestDir();
    $manifest = exportManifestBody([['key' => 'k/a.mp4', 'url' => 'https://storage.test/a.mp4']]);

    Saloon::fake([MockResponse::make($manifest, 200)]);

    exportsResourceWith(new FakeStorageGetSender)->video('vid-1', $destDir, tiers: ['renditions', 'assets']);

    Saloon::assertSent(function ($request): bool {
        if (! $request instanceof ExportVideoRequest) {
            return false;
        }

        expect($request->query()->get('tiers'))->toBe('renditions,assets');

        return true;
    });
});

it('omits the tiers query param entirely when no tiers are specified for video()', function (): void {
    $destDir = tempDestDir();
    $manifest = exportManifestBody([['key' => 'k/a.mp4', 'url' => 'https://storage.test/a.mp4']]);

    Saloon::fake([MockResponse::make($manifest, 200)]);

    exportsResourceWith(new FakeStorageGetSender)->video('vid-1', $destDir);

    Saloon::assertSent(function ($request): bool {
        if (! $request instanceof ExportVideoRequest) {
            return false;
        }

        expect($request->query()->get('tiers'))->toBeNull();

        return true;
    });
});

it('sends tiers in the POST /exports body when tiers are specified for library()', function (): void {
    $destDir = tempDestDir();
    $manifest = exportManifestBody([['key' => 'k/a.mp4', 'url' => 'https://storage.test/a.mp4']], 'library');

    Saloon::fake([
        MockResponse::make(createExportEnvelope(), 202),
        MockResponse::make(exportPollEnvelope('succeeded', $manifest), 200),
    ]);

    exportsResourceWith(new FakeStorageGetSender)->library($destDir, tiers: ['renditions']);

    Saloon::assertSent(function ($request): bool {
        if (! $request instanceof CreateExportRequest) {
            return false;
        }

        expect($request->body()->all())->toBe(['tiers' => ['renditions']]);

        return true;
    });
});

it('omits tiers from the POST /exports body when no tiers are specified for library()', function (): void {
    $destDir = tempDestDir();
    $manifest = exportManifestBody([['key' => 'k/a.mp4', 'url' => 'https://storage.test/a.mp4']], 'library');

    Saloon::fake([
        MockResponse::make(createExportEnvelope(), 202),
        MockResponse::make(exportPollEnvelope('succeeded', $manifest), 200),
    ]);

    exportsResourceWith(new FakeStorageGetSender)->library($destDir);

    Saloon::assertSent(function ($request): bool {
        if (! $request instanceof CreateExportRequest) {
            return false;
        }

        expect($request->body()->all())->toBe([]);

        return true;
    });
});

// ---------------------------------------------------------------------------
// Endpoint resolution — correct URLs
// ---------------------------------------------------------------------------

it('resolves the correct endpoints for all export request types', function (): void {
    $connector = new LakeviewConnector('https://example.test/api/v1');

    expect($connector->createPendingRequest(new ExportVideoRequest('vid-1'))->getUrl())
        ->toBe('https://example.test/api/v1/videos/vid-1/export');

    // Note: tiers query param is verified via assertSent in the tiers-specific tests
    // above; createPendingRequest does not apply constructor-set query params to the URL.

    expect($connector->createPendingRequest(new CreateExportRequest)->getUrl())
        ->toBe('https://example.test/api/v1/exports');

    expect($connector->createPendingRequest(new GetExportRequest('exp-abc'))->getUrl())
        ->toBe('https://example.test/api/v1/exports/exp-abc');
});

// ---------------------------------------------------------------------------
// DTO projection — manifest shape is parsed correctly
// ---------------------------------------------------------------------------

it('projects the manifest body into a typed ExportManifestData', function (): void {
    $raw = exportManifestBody([
        ['key' => 'users/u1/v1/source.mp4', 'url' => 'https://storage.test/source.mp4', 'kind' => 'source'],
        ['key' => 'users/u1/v1/poster.jpg', 'url' => 'https://storage.test/poster.jpg', 'kind' => 'poster'],
    ]);

    $manifest = ExportManifestData::fromArray($raw);

    expect($manifest->scope)->toBe('video')
        ->and($manifest->expiresInSeconds)->toBe(3600)
        ->and($manifest->videoCount)->toBe(1)
        ->and($manifest->objectCount)->toBe(2)
        ->and($manifest->objects)->toHaveCount(2)
        ->and($manifest->objects[0]->key)->toBe('users/u1/v1/source.mp4')
        ->and($manifest->objects[0]->kind)->toBe('source')
        ->and($manifest->objects[1]->kind)->toBe('poster')
        ->and($manifest->videos[0]->id)->toBe('vid-1');
});

it('urlForKey returns the presigned URL for a given key and null for an unknown key', function (): void {
    $manifest = ExportManifestData::fromArray(exportManifestBody([
        ['key' => 'k/source.mp4', 'url' => 'https://storage.test/source.mp4'],
    ]));

    expect($manifest->urlForKey('k/source.mp4'))->toBe('https://storage.test/source.mp4')
        ->and($manifest->urlForKey('k/missing.mp4'))->toBeNull();
});

// ---------------------------------------------------------------------------
// Wiring — service provider binding + facade entry point
// ---------------------------------------------------------------------------

it('binds GuzzleStorageGetSender as the StorageGetSender contract', function (): void {
    expect(app(StorageGetSender::class))->toBeInstanceOf(GuzzleStorageGetSender::class);
});

it('Lakeview::exports() returns an ExportsResource that uses the bound sender', function (): void {
    config()->set('lakeview-sdk.base_url', 'https://example.test/api/v1');
    app()->forgetInstance(\Lakeview\Sdk\Lakeview::class);

    $sender = new FakeStorageGetSender;
    app()->instance(StorageGetSender::class, $sender);

    $manifest = exportManifestBody([['key' => 'k/a.mp4', 'url' => 'https://storage.test/a.mp4']]);

    Saloon::fake([MockResponse::make($manifest, 200)]);

    $outcome = Lakeview::exports()->video('vid-1', tempDestDir());

    expect($outcome)->toBeInstanceOf(ExportDownloadOutcome::class)
        ->and($sender->calls)->toHaveCount(1);

    Saloon::assertSent(ExportVideoRequest::class);
});

// ---------------------------------------------------------------------------
// P1 regression — path traversal (zip-slip) guard
// ---------------------------------------------------------------------------

it('ExportDownloader rejects a manifest key containing path traversal and writes nothing outside the dest dir', function (): void {
    $destDir = tempDestDir();
    $escapeTarget = sys_get_temp_dir().'/escape.txt';
    @unlink($escapeTarget);

    $manifest = ExportManifestData::fromArray(exportManifestBody([
        ['key' => '../escape.txt', 'url' => 'https://storage.test/escape.txt'],
    ]));

    $sender = new FakeStorageGetSender;
    $downloader = new ExportDownloader(sender: $sender, sleeper: static fn (int $ms) => null);

    expect(fn () => $downloader->download($manifest, $destDir, static fn () => $manifest))
        ->toThrow(UnsafeExportKeyException::class);

    expect(file_exists($escapeTarget))->toBeFalse();
    expect($sender->calls)->toBeEmpty();
});

it('ExportDownloader rejects an empty key', function (): void {
    $manifest = ExportManifestData::fromArray(exportManifestBody([
        ['key' => '', 'url' => 'https://storage.test/obj'],
    ]));

    $downloader = new ExportDownloader(sender: new FakeStorageGetSender, sleeper: static fn (int $ms) => null);

    expect(fn () => $downloader->download($manifest, tempDestDir(), static fn () => $manifest))
        ->toThrow(UnsafeExportKeyException::class);
});

it('ExportDownloader rejects an absolute key', function (): void {
    $manifest = ExportManifestData::fromArray(exportManifestBody([
        ['key' => '/etc/passwd', 'url' => 'https://storage.test/obj'],
    ]));

    $downloader = new ExportDownloader(sender: new FakeStorageGetSender, sleeper: static fn (int $ms) => null);

    expect(fn () => $downloader->download($manifest, tempDestDir(), static fn () => $manifest))
        ->toThrow(UnsafeExportKeyException::class);
});

// ---------------------------------------------------------------------------
// P1 — export error plain-string normalisation
// ---------------------------------------------------------------------------

it('GetExportRequest normalises a plain-string error so errorReason is populated', function (): void {
    Saloon::fake([
        MockResponse::make(createExportEnvelope(), 202),
        MockResponse::make(exportPollEnvelope('failed', error: 'quota exhausted'), 200),
    ]);

    try {
        exportsResourceWith(new FakeStorageGetSender)->library(tempDestDir());
        expect(false)->toBeTrue('Expected OperationFailedException');
    } catch (OperationFailedException $exception) {
        expect($exception->errorReason)->toBe('quota exhausted')
            ->and($exception->errorClass)->toBeNull();
    }
});

// ---------------------------------------------------------------------------
// P2 — transient retry + backoff arm
// ---------------------------------------------------------------------------

it('ExportDownloader retries on a 503 and eventually succeeds, recording the capped-exponential backoff', function (): void {
    $destDir = tempDestDir();
    $url = 'https://storage.test/source.mp4';
    $key = 'users/u1/v1/source.mp4';

    $manifest = ExportManifestData::fromArray(exportManifestBody([['key' => $key, 'url' => $url]]));

    $sleeps = [];
    $sender = new FakeStorageGetSender(failuresByUrl: [$url => 2], failureStatus: 503);
    $downloader = new ExportDownloader(
        sender: $sender,
        maxObjectAttempts: 3,
        retryBaseMs: 100,
        maxBackoffMs: 30_000,
        sleeper: static function (int $ms) use (&$sleeps): void {
            $sleeps[] = $ms;
        },
    );

    $outcome = $downloader->download($manifest, $destDir, static fn () => $manifest);

    expect($outcome->downloadedKeys)->toBe([$key]);
    expect($sender->attempts)->toBe(3);
    // attempt 1 fails → sleep 100ms; attempt 2 fails → sleep 200ms; attempt 3 succeeds.
    expect($sleeps)->toBe([100, 200]);
});

it('ExportDownloader retries on a null-status transport fault', function (): void {
    $destDir = tempDestDir();
    $url = 'https://storage.test/source.mp4';
    $key = 'users/u1/v1/source.mp4';

    $manifest = ExportManifestData::fromArray(exportManifestBody([['key' => $key, 'url' => $url]]));

    $sender = new FakeStorageGetSender(failuresByUrl: [$url => 1], failureStatus: null);
    $downloader = new ExportDownloader(sender: $sender, sleeper: static fn (int $ms) => null);

    $outcome = $downloader->download($manifest, $destDir, static fn () => $manifest);

    expect($outcome->downloadedKeys)->toBe([$key]);
    expect($sender->attempts)->toBe(2);
});

it('ExportDownloader fails fast on a 404 without any retry', function (): void {
    $url = 'https://storage.test/source.mp4';
    $key = 'users/u1/v1/source.mp4';

    $manifest = ExportManifestData::fromArray(exportManifestBody([['key' => $key, 'url' => $url]]));

    $sender = new FakeStorageGetSender(failuresByUrl: [$url => 99], failureStatus: 404);
    $downloader = new ExportDownloader(sender: $sender, sleeper: static fn (int $ms) => null);

    expect(fn () => $downloader->download($manifest, tempDestDir(), static fn () => $manifest))
        ->toThrow(StorageGetException::class);

    // 404 is permanent — one attempt only, no retries.
    expect($sender->attempts)->toBe(1);
});

it('library() throws UnexpectedOperationStatusException on an unrecognised poll status', function (): void {
    Saloon::fake([
        MockResponse::make(createExportEnvelope(), 202),
        MockResponse::make(exportPollEnvelope('unknown_status'), 200),
    ]);

    expect(fn () => exportsResourceWith(new FakeStorageGetSender)->library(tempDestDir()))
        ->toThrow(UnexpectedOperationStatusException::class);
});

it('library() throws RuntimeException when the export succeeds but meta.manifest is null', function (): void {
    Saloon::fake([
        MockResponse::make(createExportEnvelope(), 202),
        MockResponse::make(exportPollEnvelope('succeeded', manifest: null), 200),
    ]);

    expect(fn () => exportsResourceWith(new FakeStorageGetSender)->library(tempDestDir()))
        ->toThrow(RuntimeException::class, 'meta.manifest is null');
});

// ---------------------------------------------------------------------------
// P2 — stale URL when key is absent from the re-fetched manifest
// ---------------------------------------------------------------------------

it('video() throws a descriptive error when the re-fetched manifest no longer contains the expired key', function (): void {
    $url = 'https://storage.test/source.mp4';
    $key = 'users/u1/v1/source.mp4';

    $manifestA = exportManifestBody([['key' => $key, 'url' => $url]]);
    // Re-fetch returns a manifest with a different key — original key is gone.
    $manifestEmpty = exportManifestBody([['key' => 'users/u1/v1/other.mp4', 'url' => 'https://storage.test/other.mp4']]);

    Saloon::fake([
        MockResponse::make($manifestA, 200),
        MockResponse::make($manifestEmpty, 200),
    ]);

    $sender = new FakeStorageGetSender(failuresByUrl: [$url => 99]);

    expect(fn () => exportsResourceWith($sender)->video('vid-1', tempDestDir()))
        ->toThrow(RuntimeException::class, 'no longer present in the re-fetched manifest');
});

// ---------------------------------------------------------------------------
// P3 — library() refetch re-enters waitForExport on a non-terminal re-poll
// ---------------------------------------------------------------------------

it('library() refetch closure re-polls until terminal when the export is still running during a re-fetch', function (): void {
    $destDir = tempDestDir();
    $urlA = 'https://storage.test/source-expired.mp4';
    $urlAp = 'https://storage.test/source-fresh.mp4';
    $key = 'users/u1/v1/source.mp4';

    $manifestA = exportManifestBody([['key' => $key, 'url' => $urlA]], 'library');
    $manifestAp = exportManifestBody([['key' => $key, 'url' => $urlAp]], 'library');

    $sleeper = new RecordingSleeper;

    Saloon::fake([
        MockResponse::make(createExportEnvelope(), 202),                        // POST /exports
        MockResponse::make(exportPollEnvelope('succeeded', $manifestA), 200),   // initial waitForExport → terminal
        MockResponse::make(exportPollEnvelope('running', null, 1), 200),        // refetch waitForExport poll 1 → transient
        MockResponse::make(exportPollEnvelope('succeeded', $manifestAp), 200),  // refetch waitForExport poll 2 → terminal
    ]);

    $sender = new FakeStorageGetSender(failuresByUrl: [$urlA => 1]);
    $outcome = exportsResourceWith($sender, $sleeper)->library($destDir);

    Saloon::assertSentCount(4);
    expect($outcome->downloadedKeys)->toBe([$key]);
    expect($sender->calls[0]['url'])->toBe($urlAp);
});
