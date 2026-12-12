<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\ExportManifestData;
use Lakeview\Sdk\Enums\OperationStatus;
use Lakeview\Sdk\Exceptions\OperationFailedException;
use Lakeview\Sdk\Exceptions\OperationTimedOutException;
use Lakeview\Sdk\Export\ExportDownloader;
use Lakeview\Sdk\Export\ExportDownloadOutcome;
use Lakeview\Sdk\Export\ExportDownloadProgress;
use Lakeview\Sdk\Export\ExportManifestMissingException;
use Lakeview\Sdk\Export\UnsafeExportKeyException;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Http\StorageGetException;
use Lakeview\Sdk\Requests\Exports\CreateExportRequest;
use Lakeview\Sdk\Requests\Exports\ExportVideoRequest;
use Lakeview\Sdk\Resources\ExportsResource;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

/**
 * A failing storage GET answers 403 by default, because an expired presigned URL is
 * the failure that makes the downloader fetch the manifest again.
 *
 * @param  array<string, int>  $failuresByUrl
 */
function exportsResource(array $failuresByUrl = [], ?int $failureStatus = 403): ExportsResource
{
    fakeStorage($failuresByUrl, $failureStatus);

    return new ExportsResource(fakeConnector());
}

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

it('manifestForVideo fetches the manifest without downloading any objects', function (): void {
    $manifest = exportManifestBody([
        ['key' => 'users/u1/videos/v1/source.mp4', 'url' => 'https://storage.test/source.mp4'],
        ['key' => 'users/u1/videos/v1/poster.jpg', 'url' => 'https://storage.test/poster.jpg'],
    ]);

    Saloon::fake([MockResponse::make($manifest, 200)]);

    $result = exportsResource()->manifestForVideo('vid-1');

    expect($result->scope)->toBe('video')
        ->and($result->objectCount)->toBe(2)
        ->and($result->objects[0]->key)->toBe('users/u1/videos/v1/source.mp4')
        ->and(storageCalls())->toBeEmpty(); // nothing downloaded

    Saloon::assertSent(ExportVideoRequest::class);
});

it('video() downloads all objects to their correct local paths', function (): void {
    $destDir = tempDestDir();

    $manifest = exportManifestBody([
        ['key' => 'users/u1/videos/v1/source.mp4', 'url' => 'https://storage.test/source.mp4'],
        ['key' => 'users/u1/videos/v1/poster.jpg', 'url' => 'https://storage.test/poster.jpg'],
    ]);

    Saloon::fake([MockResponse::make($manifest, 200)]);

    $outcome = exportsResource()->video('vid-1', $destDir);

    expect($outcome->paused)->toBeFalse()
        ->and($outcome->downloadedKeys)->toBe([
            'users/u1/videos/v1/source.mp4',
            'users/u1/videos/v1/poster.jpg',
        ])
        ->and(file_exists($destDir.'/users/u1/videos/v1/source.mp4'))->toBeTrue()
        ->and(file_exists($destDir.'/users/u1/videos/v1/poster.jpg'))->toBeTrue();

    expect(storageCalls())->toHaveCount(2);
});

it('video() creates a destination folder that does not exist yet', function (): void {
    $destDir = tempDestDir().'/backups/lakeview';

    $manifest = exportManifestBody([
        ['key' => 'users/u1/videos/v1/source.mp4', 'url' => 'https://storage.test/source.mp4'],
    ]);

    Saloon::fake([MockResponse::make($manifest, 200)]);

    $outcome = exportsResource()->video('vid-1', $destDir);

    expect($outcome->downloadedKeys)->toBe(['users/u1/videos/v1/source.mp4'])
        ->and(file_exists($destDir.'/users/u1/videos/v1/source.mp4'))->toBeTrue();
});

it('video() pauses after the current object when the progress callback returns false', function (): void {
    $destDir = tempDestDir();

    $manifest = exportManifestBody([
        ['key' => 'users/u1/v1/source.mp4', 'url' => 'https://storage.test/source.mp4'],
        ['key' => 'users/u1/v1/poster.jpg', 'url' => 'https://storage.test/poster.jpg'],
    ]);

    Saloon::fake([MockResponse::make($manifest, 200)]);

    $outcome = exportsResource()->video(
        'vid-1',
        $destDir,
        onProgress: static fn (ExportDownloadProgress $p): false => false,
    );

    expect($outcome->paused)->toBeTrue()
        ->and($outcome->downloadedKeys)->toHaveCount(1)
        // Only the first object was downloaded before the pause.
        ->and(storageCalls())->toHaveCount(1);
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

    exportsResource()->video(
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

it('library() creates an export, polls until succeeded, then downloads the manifest', function (): void {
    $destDir = tempDestDir();
    $objects = [['key' => 'users/u1/videos/v1/source.mp4', 'url' => 'https://storage.test/source.mp4']];
    $manifest = exportManifestBody($objects, 'library');

    Saloon::fake([
        MockResponse::make(createExportEnvelope(), 202),                              // POST /exports
        MockResponse::make(exportPollEnvelope('running', null, pollAfter: 3), 200),  // GET /exports/exp-1
        MockResponse::make(exportPollEnvelope('succeeded', $manifest), 200),         // GET /exports/exp-1
    ]);

    $outcome = exportsResource()->library($destDir);

    expect($outcome->paused)->toBeFalse()
        ->and($outcome->downloadedKeys)->toBe(['users/u1/videos/v1/source.mp4']);

    Saloon::assertSent(CreateExportRequest::class);
    // 1 create + 2 polls (running then succeeded)
    Saloon::assertSentCount(3);

    // One sleep after the running poll, none after the succeeded one.
    expect($this->pauses())->toBe([3000]);
});

it('library() throws a named exception when a succeeded export has no manifest', function (): void {
    Saloon::fake([
        MockResponse::make(createExportEnvelope(), 202),
        MockResponse::make(exportPollEnvelope('succeeded'), 200),
    ]);

    expect(fn (): ExportDownloadOutcome => exportsResource()->library(tempDestDir()))
        ->toThrow(ExportManifestMissingException::class, 'Export exp-1 succeeded without a manifest.');
});

it('library() throws OperationFailedException when the export fails', function (): void {
    Saloon::fake([
        MockResponse::make(createExportEnvelope(), 202),
        MockResponse::make(exportPollEnvelope('failed', null, pollAfter: null, error: ['class' => 'rejected', 'reason' => 'too_many_objects']), 200),
    ]);

    try {
        exportsResource()->library(tempDestDir());
        expect(false)->toBeTrue('Expected OperationFailedException.');
    } catch (OperationFailedException $exception) {
        expect($exception->status)->toBe(OperationStatus::Failed)
            ->and($exception->errorClass)->toBe('rejected')
            ->and($exception->errorReason)->toBe('too_many_objects');
    }

    // The failure stops the export before any download starts.
    expect(storageCalls())->toBeEmpty();
});

it('library() throws OperationFailedException when the export is cancelled', function (): void {
    Saloon::fake([
        MockResponse::make(createExportEnvelope(), 202),
        MockResponse::make(exportPollEnvelope('cancelled'), 200),
    ]);

    expect(fn (): ExportDownloadOutcome => exportsResource()->library(tempDestDir()))
        ->toThrow(OperationFailedException::class);
});

it('library() throws OperationTimedOutException when the export never reaches a terminal status', function (): void {
    Saloon::fake([
        MockResponse::make(createExportEnvelope(), 202),
        MockResponse::make(exportPollEnvelope('running', null, 1), 200),
        MockResponse::make(exportPollEnvelope('running', null, 1), 200),
        MockResponse::make(exportPollEnvelope('running', null, 1), 200),
    ]);

    try {
        exportsResource()->library(tempDestDir(), maxPolls: 3);
        expect(false)->toBeTrue('Expected OperationTimedOutException.');
    } catch (OperationTimedOutException $exception) {
        expect($exception->operationId)->toBe('exp-1')
            ->and($exception->lastStatus)->toBe(OperationStatus::Running)
            ->and($exception->maxPolls)->toBe(3);
    }

    // Three polls and two sleeps: there is no sleep after the last poll.
    Saloon::assertSentCount(4); // 1 create + 3 polls
    expect($this->pauses())->toBe([1000, 1000]);
});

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

    // Storage answers 403 exactly once on URL A, then succeeds on URL A'.
    $outcome = exportsResource(failuresByUrl: [$urlA => 1])->video('vid-1', $destDir);

    // Two ExportVideoRequest calls: initial + re-fetch.
    Saloon::assertSentCount(2);

    expect($outcome->paused)->toBeFalse()
        ->and($outcome->downloadedKeys)->toBe([$key])
        ->and(file_exists($destDir.'/'.$key))->toBeTrue();

    expect(storageCalls())->toHaveCount(1)
        ->and(storageCalls()[0]['url'])->toBe($urlAp);

    // Total attempts: 1 failure (URL A) + 1 success (URL A') = 2.
    expect(storageAttempts())->toBe(2);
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

    // Storage answers 403 once on URL A, then succeeds on URL A'.
    $outcome = exportsResource(failuresByUrl: [$urlA => 1])->library($destDir);

    // 1 create + 1 poll + 1 re-fetch = 3 Saloon calls.
    Saloon::assertSentCount(3);

    expect($outcome->paused)->toBeFalse()
        ->and($outcome->downloadedKeys)->toBe([$key]);

    expect(storageCalls()[0]['url'])->toBe($urlAp);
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

    // Storage always answers 403 for this URL.

    expect(fn (): ExportDownloadOutcome => exportsResource(failuresByUrl: [$urlA => 99])->video('vid-1', $destDir))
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
    $outcome = exportsResource(failuresByUrl: [$urlA1 => 1])->video('vid-1', $destDir);

    expect($outcome->downloadedKeys)->toBe([$key1, $key2]);

    // After the re-fetch the fresh URL is used for both objects.
    $usedUrls = array_column(storageCalls(), 'url');
    expect($usedUrls)->toBe([$urlA1p, $urlA2p]);
});

it('video() stops at a later object the re-fetched manifest dropped, without trying its stale URL', function (): void {
    $urlA1 = 'https://storage.test/a1-expired.mp4';
    $urlA2 = 'https://storage.test/a2-stale.jpg';
    $urlA1p = 'https://storage.test/a1-fresh.mp4';
    $key1 = 'users/u1/v1/source.mp4';
    $key2 = 'users/u1/v1/poster.jpg';

    Saloon::fake([
        MockResponse::make(exportManifestBody([
            ['key' => $key1, 'url' => $urlA1],
            ['key' => $key2, 'url' => $urlA2],
        ]), 200),
        // The re-fetch does not list the poster.
        MockResponse::make(exportManifestBody([['key' => $key1, 'url' => $urlA1p]]), 200),
    ]);

    expect(fn (): ExportDownloadOutcome => exportsResource(failuresByUrl: [$urlA1 => 1])->video('vid-1', tempDestDir()))
        ->toThrow(RuntimeException::class, "Object '{$key2}' is no longer present in the re-fetched manifest.");

    expect(array_column(storageCalls(), 'url'))->toBe([$urlA1p]);
});

it('sends or omits the ?tiers= query param for video() based on the caller-specified tiers', function (?array $tiers, ?string $expectedQuery): void {
    $destDir = tempDestDir();
    $manifest = exportManifestBody([['key' => 'k/a.mp4', 'url' => 'https://storage.test/a.mp4']]);

    Saloon::fake([MockResponse::make($manifest, 200)]);

    $tiers === null
        ? exportsResource()->video('vid-1', $destDir)
        : exportsResource()->video('vid-1', $destDir, tiers: $tiers);

    Saloon::assertSent(function ($request) use ($expectedQuery): bool {
        if (! $request instanceof ExportVideoRequest) {
            return false;
        }

        expect($request->query()->get('tiers'))->toBe($expectedQuery);

        return true;
    });
})->with([
    'tiers specified' => [['renditions', 'assets'], 'renditions,assets'],
    'tiers omitted' => [null, null],
]);

it('sends or omits tiers in the POST /exports body for library() based on the caller-specified tiers', function (?array $tiers, array $expectedBody): void {
    $destDir = tempDestDir();
    $manifest = exportManifestBody([['key' => 'k/a.mp4', 'url' => 'https://storage.test/a.mp4']], 'library');

    Saloon::fake([
        MockResponse::make(createExportEnvelope(), 202),
        MockResponse::make(exportPollEnvelope('succeeded', $manifest), 200),
    ]);

    $tiers === null
        ? exportsResource()->library($destDir)
        : exportsResource()->library($destDir, tiers: $tiers);

    Saloon::assertSent(function ($request) use ($expectedBody): bool {
        if (! $request instanceof CreateExportRequest) {
            return false;
        }

        expect($request->body()->all())->toBe($expectedBody);

        return true;
    });
})->with([
    'tiers specified' => [['renditions'], ['tiers' => ['renditions']]],
    'tiers omitted' => [null, []],
]);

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

it('Lakeview::exports() returns an ExportsResource that downloads from storage', function (): void {
    config()->set('lakeview-sdk.base_url', 'https://example.test/api/v1');
    app()->forgetInstance(\Lakeview\Sdk\Lakeview::class);

    fakeStorage();

    $manifest = exportManifestBody([['key' => 'k/a.mp4', 'url' => 'https://storage.test/a.mp4']]);

    Saloon::fake([MockResponse::make($manifest, 200)]);

    $outcome = Lakeview::exports()->video('vid-1', tempDestDir());

    expect(storageCalls())->toHaveCount(1);

    Saloon::assertSent(ExportVideoRequest::class);
});

it('ExportDownloader rejects an unsafe manifest key and downloads nothing', function (string $key, ?string $escapeTarget): void {
    if ($escapeTarget !== null) {
        @unlink($escapeTarget);
    }

    $manifest = ExportManifestData::fromArray(exportManifestBody([
        ['key' => $key, 'url' => 'https://storage.test/escape.txt'],
    ]));

    fakeStorage();
    $downloader = new ExportDownloader;

    expect(fn (): ExportDownloadOutcome => $downloader->download($manifest, tempDestDir(), static fn (): ExportManifestData => $manifest))
        ->toThrow(UnsafeExportKeyException::class);

    expect(storageCalls())->toBeEmpty();

    if ($escapeTarget !== null) {
        expect(file_exists($escapeTarget))->toBeFalse();
    }
})->with([
    'dot-dot traversal' => ['../escape.txt', sys_get_temp_dir().'/escape.txt'],
    'empty key' => ['', null],
    'absolute key' => ['/etc/passwd', null],
]);

it('ExportDownloader rejects a key whose non-terminal component is a symlink escaping the destination', function (): void {
    // A multi-segment key like `link/sub/evil.txt` where `link` is a symlink out
    // of the destination: the immediate parent (`link/sub`) does not exist yet, so
    // a check that only canonicalizes the parent would fall back to the raw string
    // and pass, then the recursive mkdir would follow `link` and write outside.
    $dest = tempDestDir();
    $outside = sys_get_temp_dir().'/lkv-escape-'.bin2hex(random_bytes(6));
    mkdir($outside, 0755);
    symlink($outside, $dest.'/link');

    $escapeTarget = $outside.'/sub/evil.txt';
    @unlink($escapeTarget);

    $manifest = ExportManifestData::fromArray(exportManifestBody([
        ['key' => 'link/sub/evil.txt', 'url' => 'https://storage.test/escape.txt'],
    ]));

    fakeStorage();
    $downloader = new ExportDownloader;

    expect(fn (): ExportDownloadOutcome => $downloader->download($manifest, $dest, static fn (): ExportManifestData => $manifest))
        ->toThrow(UnsafeExportKeyException::class);

    expect(storageCalls())->toBeEmpty()
        ->and(file_exists($escapeTarget))->toBeFalse();

    @rmdir($outside.'/sub');
    @rmdir($outside);
});

it('ExportDownloader retries on a 503 and eventually succeeds, doubling the backoff', function (): void {
    $destDir = tempDestDir();
    $url = 'https://storage.test/source.mp4';
    $key = 'users/u1/v1/source.mp4';

    $manifest = ExportManifestData::fromArray(exportManifestBody([['key' => $key, 'url' => $url]]));

    fakeStorage(failuresByUrl: [$url => 2], failureStatus: 503);
    $downloader = new ExportDownloader;

    $outcome = $downloader->download($manifest, $destDir, static fn (): ExportManifestData => $manifest);

    expect($outcome->downloadedKeys)->toBe([$key]);
    expect(storageAttempts())->toBe(3);
    expect($this->pauses())->toBe([100, 200]);
});

it('ExportDownloader retries on a null-status transport fault', function (): void {
    $destDir = tempDestDir();
    $url = 'https://storage.test/source.mp4';
    $key = 'users/u1/v1/source.mp4';

    $manifest = ExportManifestData::fromArray(exportManifestBody([['key' => $key, 'url' => $url]]));

    fakeStorage(failuresByUrl: [$url => 1], failureStatus: null);
    $downloader = new ExportDownloader;

    $outcome = $downloader->download($manifest, $destDir, static fn (): ExportManifestData => $manifest);

    expect($outcome->downloadedKeys)->toBe([$key]);
    expect(storageAttempts())->toBe(2);
});

it('ExportDownloader fails fast on a 404 without any retry', function (): void {
    $url = 'https://storage.test/source.mp4';
    $key = 'users/u1/v1/source.mp4';

    $manifest = ExportManifestData::fromArray(exportManifestBody([['key' => $key, 'url' => $url]]));

    fakeStorage(failuresByUrl: [$url => 99], failureStatus: 404);
    $downloader = new ExportDownloader;

    expect(fn (): ExportDownloadOutcome => $downloader->download($manifest, tempDestDir(), static fn (): ExportManifestData => $manifest))
        ->toThrow(StorageGetException::class);

    // 404 is permanent, so one attempt and no retries.
    expect(storageAttempts())->toBe(1);
});

it('video() throws a descriptive error when the re-fetched manifest no longer contains the expired key', function (): void {
    $url = 'https://storage.test/source.mp4';
    $key = 'users/u1/v1/source.mp4';

    $manifestA = exportManifestBody([['key' => $key, 'url' => $url]]);
    // The re-fetched manifest does not have the original key.
    $manifestEmpty = exportManifestBody([['key' => 'users/u1/v1/other.mp4', 'url' => 'https://storage.test/other.mp4']]);

    Saloon::fake([
        MockResponse::make($manifestA, 200),
        MockResponse::make($manifestEmpty, 200),
    ]);

    expect(fn (): ExportDownloadOutcome => exportsResource(failuresByUrl: [$url => 99])->video('vid-1', tempDestDir()))
        ->toThrow(RuntimeException::class, 'no longer present in the re-fetched manifest');
});

it('library() refetch closure re-polls until terminal when the export is still running during a re-fetch', function (): void {
    $destDir = tempDestDir();
    $urlA = 'https://storage.test/source-expired.mp4';
    $urlAp = 'https://storage.test/source-fresh.mp4';
    $key = 'users/u1/v1/source.mp4';

    $manifestA = exportManifestBody([['key' => $key, 'url' => $urlA]], 'library');
    $manifestAp = exportManifestBody([['key' => $key, 'url' => $urlAp]], 'library');

    Saloon::fake([
        MockResponse::make(createExportEnvelope(), 202),                        // POST /exports
        MockResponse::make(exportPollEnvelope('succeeded', $manifestA), 200),   // initial waitForExport → terminal
        MockResponse::make(exportPollEnvelope('running', null, 1), 200),        // refetch waitForExport poll 1 → transient
        MockResponse::make(exportPollEnvelope('succeeded', $manifestAp), 200),  // refetch waitForExport poll 2 → terminal
    ]);

    $outcome = exportsResource(failuresByUrl: [$urlA => 1])->library($destDir);

    Saloon::assertSentCount(4);
    expect($outcome->downloadedKeys)->toBe([$key]);
    expect(storageCalls()[0]['url'])->toBe($urlAp);
});

it('library() refuses a wait that allows no poll, before it creates the Export', function (): void {
    $mock = Saloon::fake([MockResponse::make(createExportEnvelope(), 202)]);

    expect(fn (): ExportDownloadOutcome => exportsResource()->library(tempDestDir(), maxPolls: 0))
        ->toThrow(InvalidArgumentException::class);

    $mock->assertNothingSent();
});

it('ExportDownloader checks every key before it downloads anything', function (): void {
    $manifest = ExportManifestData::fromArray(exportManifestBody([
        ['key' => 'vid-1/source.mp4', 'url' => 'https://storage.test/source.mp4'],
        ['key' => '../escape.txt', 'url' => 'https://storage.test/escape.txt'],
    ]));
    $destination = tempDestDir();

    fakeStorage();

    expect(fn (): ExportDownloadOutcome => new ExportDownloader()->download($manifest, $destination, static fn (): ExportManifestData => $manifest))
        ->toThrow(UnsafeExportKeyException::class);

    expect(storageCalls())->toBeEmpty()
        ->and(file_exists($destination.'/vid-1/source.mp4'))->toBeFalse();
});
