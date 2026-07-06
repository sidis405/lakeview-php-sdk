<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Export;

use Closure;
use Lakeview\Sdk\Data\ExportManifestData;
use Lakeview\Sdk\Http\StorageGetException;
use Lakeview\Sdk\Http\StorageGetSender;
use Lakeview\Sdk\Retry\RealSleeper;
use Lakeview\Sdk\Retry\Sleeper;
use RuntimeException;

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

    private readonly Sleeper $sleeper;

    /**
     * @param  StorageGetSender  $sender  The storage GET seam.
     * @param  int  $maxObjectAttempts  Transient-retry attempts per re-fetch segment before surfacing the failure. The counter resets on each re-fetch, so the total attempts across re-fetches is `maxObjectAttempts × MAX_REFETCHES_PER_OBJECT`.
     * @param  int  $retryBaseMs  Base backoff in milliseconds, doubled each attempt.
     * @param  int  $maxBackoffMs  Ceiling on a single backoff wait so the doubling never runs away.
     * @param  Sleeper|null  $sleeper  The sleep seam. Defaults to a real wall-clock pause; a test substitutes a recorder.
     */
    public function __construct(
        private readonly StorageGetSender $sender,
        private readonly int $maxObjectAttempts = 3,
        private readonly int $retryBaseMs = 100,
        private readonly int $maxBackoffMs = 30_000,
        ?Sleeper $sleeper = null,
    ) {
        $this->sleeper = $sleeper ?? new RealSleeper;
    }

    /**
     * Download every object in `$manifest->objects` to `$destinationDir` and
     * return an outcome listing the keys written in this run.
     *
     * @param  Closure(): ExportManifestData  $refetch  Called when a presigned URL expires mid-download; must return a fresh manifest with re-signed URLs.
     * @param  Closure(ExportDownloadProgress): bool|void|null  $onProgress  Called after each object; return false to pause.
     */
    public function download(
        ExportManifestData $manifest,
        string $destinationDir,
        Closure $refetch,
        ?Closure $onProgress = null,
    ): ExportDownloadOutcome {
        // Build a mutable url-by-key map so re-fetches can splice in fresh URLs
        // for the remaining objects without restarting the iteration.
        $urlMap = [];
        foreach ($manifest->objects as $object) {
            $urlMap[$object->key] = $object->url;
        }

        $downloadedKeys = [];
        $bytesDownloaded = 0;
        $totalObjects = count($manifest->objects);

        foreach ($manifest->objects as $object) {
            $localPath = $this->resolveLocalPath($destinationDir, $object->key);
            $url = $urlMap[$object->key] ?? $object->url;

            $bytes = $this->downloadWithRetry($object->key, $url, $localPath, $urlMap, $refetch);

            $downloadedKeys[] = $object->key;
            $bytesDownloaded += $bytes;
            $objectsCompleted = count($downloadedKeys);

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
                    // benefit, then verify the current key is still in the manifest.
                    $keyInFresh = false;
                    foreach ($freshManifest->objects as $freshObject) {
                        $urlMap[$freshObject->key] = $freshObject->url;
                        if ($freshObject->key === $key) {
                            $keyInFresh = true;
                        }
                    }

                    if (! $keyInFresh) {
                        throw new RuntimeException(
                            "Object '{$key}' is no longer present in the re-fetched manifest."
                        );
                    }

                    $url = $urlMap[$key];
                    $attempt = 0;

                    continue;
                }

                if (! $exception->isRetryable() || $attempt >= $this->maxObjectAttempts) {
                    throw $exception;
                }

                $this->sleeper->sleep($this->backoffMs($attempt));
            }
        }
    }

    /**
     * Resolve and validate the local path for a manifest object key.
     *
     * Rejects keys that are empty, absolute, contain a Windows drive specifier,
     * include a `..` segment, or resolve outside the canonical destination
     * directory (defense-in-depth against symlink tricks).
     *
     * @throws UnsafeExportKeyException When the key would escape the destination directory.
     */
    private function resolveLocalPath(string $destinationDir, string $key): string
    {
        if ($key === '') {
            throw new UnsafeExportKeyException('Manifest object key is empty.');
        }

        if ($key[0] === '/' || $key[0] === '\\') {
            throw new UnsafeExportKeyException("Unsafe export key '{$key}': absolute paths are not allowed.");
        }

        if (preg_match('#^[A-Za-z]:#', $key)) {
            throw new UnsafeExportKeyException("Unsafe export key '{$key}': Windows drive specifiers are not allowed.");
        }

        foreach (explode('/', str_replace('\\', '/', $key)) as $segment) {
            if ($segment === '..') {
                throw new UnsafeExportKeyException("Unsafe export key '{$key}': path traversal via '..' is not allowed.");
            }
        }

        $base = realpath($destinationDir) ?: $destinationDir;
        $target = $base.'/'.$key;

        // Canonicalize the deepest ancestor that already exists, not just the
        // immediate parent: for a multi-segment key like `link/sub/file`, the
        // parent `link/sub` does not exist yet, so realpath() would return false
        // and a naive check would fall back to the unresolved string and pass —
        // even when `link` is a symlink escaping the destination. Walking up to
        // the first existing directory and resolving that closes the gap, because
        // the recursive mkdir will follow that same symlink when it creates the
        // rest of the path.
        $ancestor = dirname($target);
        while (($ancestorReal = realpath($ancestor)) === false && $ancestor !== dirname($ancestor)) {
            $ancestor = dirname($ancestor);
        }

        $check = $ancestorReal !== false ? $ancestorReal : $ancestor;

        if ($check !== $base && ! str_starts_with($check.'/', $base.'/')) {
            throw new UnsafeExportKeyException("Unsafe export key '{$key}': resolved path escapes the destination directory.");
        }

        return $target;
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
