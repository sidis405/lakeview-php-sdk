<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Export;

use Closure;
use Lakeview\Sdk\Data\ExportManifestData;
use Lakeview\Sdk\Http\StorageGetException;
use Lakeview\Sdk\Http\StorageGetSender;

/**
 * Drives the object-by-object download of an export manifest to a local directory.
 *
 * For each object in the manifest it streams bytes from the presigned URL directly
 * to `$destinationDir/$object->key`, preserving the storage key hierarchy under
 * the destination root so the layout mirrors the account's storage prefix. It
 * never loads a whole object into memory.
 *
 * **Re-fetch on expiry.** Presigned URLs expire after `manifest.expiresInSeconds`.
 * When a long download outlives the expiry, the storage layer returns a 403. On
 * a 403 the downloader calls the injected `$refetch` closure (which the resource
 * re-fetches or re-polls to get freshly signed URLs), updates its internal URL
 * map from the fresh manifest, and retries the current object. Re-fetches per
 * object are bounded at {@see self::MAX_REFETCHES_PER_OBJECT} so a server that
 * keeps returning 403 fails loudly rather than looping forever.
 *
 * Transient failures (transport fault, timeout, 5xx, 408, 429) are retried with
 * capped exponential backoff via an injectable sleeper. Permanent failures (other
 * 4xx) fail fast without retry.
 *
 * After each completed object the caller's `$onProgress` callback receives an
 * {@see ExportDownloadProgress} snapshot. Returning `false` from the callback
 * pauses the run after the current object.
 */
class ExportDownloader
{
    /**
     * Maximum number of manifest re-fetches per object before giving up on a URL
     * that keeps returning 403. Bounds the re-fetch loop so an always-expired
     * server cannot spin forever.
     */
    private const MAX_REFETCHES_PER_OBJECT = 2;

    private readonly Closure $sleeper;

    /**
     * @param  StorageGetSender  $sender  The storage GET seam.
     * @param  int  $maxObjectAttempts  Total transient-retry attempts per object before surfacing the failure.
     * @param  int  $retryBaseMs  Base backoff in milliseconds, doubled each attempt.
     * @param  int  $maxBackoffMs  Ceiling on a single backoff wait so the doubling never runs away.
     * @param  Closure|null  $sleeper  Injectable sleep, `fn (int $ms): void`. Defaults to usleep so tests can no-op it.
     */
    public function __construct(
        private readonly StorageGetSender $sender,
        private readonly int $maxObjectAttempts = 3,
        private readonly int $retryBaseMs = 100,
        private readonly int $maxBackoffMs = 30_000,
        ?Closure $sleeper = null,
    ) {
        $this->sleeper = $sleeper ?? static function (int $ms): void {
            usleep($ms * 1000);
        };
    }

    /**
     * Download every object in `$manifest->objects` to `$destinationDir` and
     * return an outcome listing the keys written in this run.
     *
     * @param  Closure(): ExportManifestData  $refetch  Called when a presigned URL expires mid-download; must return a fresh manifest with re-signed URLs.
     * @param  Closure(ExportDownloadProgress): bool|void|null  $onProgress  Called after each object; return false to pause.
     * @param  list<string>  $alreadyDoneKeys  Storage keys already present locally — skipped without re-downloading.
     */
    public function download(
        ExportManifestData $manifest,
        string $destinationDir,
        Closure $refetch,
        ?Closure $onProgress = null,
        array $alreadyDoneKeys = [],
    ): ExportDownloadOutcome {
        // Build a mutable url-by-key map so re-fetches can splice in fresh URLs
        // for the remaining objects without restarting the iteration.
        $urlMap = [];
        foreach ($manifest->objects as $object) {
            $urlMap[$object->key] = $object->url;
        }

        $done = array_flip($alreadyDoneKeys);
        $downloadedKeys = [];
        $bytesDownloaded = 0;
        $totalObjects = count($manifest->objects);

        foreach ($manifest->objects as $object) {
            if (isset($done[$object->key])) {
                continue;
            }

            $localPath = rtrim($destinationDir, '/').'/'.$object->key;
            $url = $urlMap[$object->key] ?? $object->url;

            $bytes = $this->downloadWithRetry($object->key, $url, $localPath, $urlMap, $refetch);

            $downloadedKeys[] = $object->key;
            $bytesDownloaded += $bytes;
            $objectsCompleted = count($alreadyDoneKeys) + count($downloadedKeys);

            if ($onProgress !== null) {
                $continue = $onProgress(new ExportDownloadProgress(
                    objectsCompleted: $objectsCompleted,
                    totalObjects: $totalObjects,
                    bytesDownloaded: $bytesDownloaded,
                ));

                if ($continue === false) {
                    return new ExportDownloadOutcome(
                        downloadedKeys: $downloadedKeys,
                        paused: true,
                    );
                }
            }
        }

        return new ExportDownloadOutcome(
            downloadedKeys: $downloadedKeys,
            paused: false,
        );
    }

    /**
     * Download a single object, handling both transient retries (backoff) and
     * expiry re-fetches (fresh URL via manifest re-fetch), returning bytes written.
     *
     * The `$urlMap` is mutated in place when a re-fetch refreshes the URL for this
     * key, so subsequent objects benefit from the freshest URLs without another
     * re-fetch call.
     *
     * @param  array<string, string>  $urlMap  Mutable map of key → current presigned URL; updated on re-fetch.
     */
    private function downloadWithRetry(
        string $key,
        string $startUrl,
        string $localPath,
        array &$urlMap,
        Closure $refetch,
    ): int {
        $url = $startUrl;
        $attempt = 0;
        $refetchCount = 0;

        while (true) {
            $attempt++;

            try {
                return $this->sender->download($url, $localPath);
            } catch (StorageGetException $exception) {
                if ($exception->isExpired()) {
                    if ($refetchCount >= self::MAX_REFETCHES_PER_OBJECT) {
                        throw $exception;
                    }

                    $refetchCount++;
                    $freshManifest = ($refetch)();

                    // Splice fresh URLs into the shared map so later objects also
                    // benefit, then resolve the current key's fresh URL.
                    foreach ($freshManifest->objects as $freshObject) {
                        $urlMap[$freshObject->key] = $freshObject->url;
                    }

                    $url = $urlMap[$key] ?? $url;
                    $attempt = 0;

                    continue;
                }

                if (! $exception->isRetryable() || $attempt >= $this->maxObjectAttempts) {
                    throw $exception;
                }

                ($this->sleeper)($this->backoffMs($attempt));
            }
        }
    }

    /**
     * The backoff for an attempt: base doubled each attempt, capped so the wait
     * never runs away on a long-failing object.
     */
    private function backoffMs(int $attempt): int
    {
        return (int) min($this->retryBaseMs * (2 ** ($attempt - 1)), $this->maxBackoffMs);
    }
}
