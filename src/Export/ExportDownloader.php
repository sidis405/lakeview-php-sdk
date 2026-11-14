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
 * A long download can outlive the presigned URLs, and storage then answers 403. That
 * triggers a manifest re-fetch for freshly signed URLs and a retry of the current object.
 */
class ExportDownloader
{
    /** Bounds the re-fetch loop so a server that always answers 403 cannot spin it forever. */
    private const int MAX_REFETCHES_PER_OBJECT = 2;

    private readonly Sleeper $sleeper;

    /**
     * @param  int  $maxObjectAttempts  Resets on each re-fetch, so one object gets up to `maxObjectAttempts × (MAX_REFETCHES_PER_OBJECT + 1)` attempts.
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
     * @param  Closure(): ExportManifestData  $refetch  Must return a manifest with re-signed URLs.
     * @param  (Closure(ExportDownloadProgress): mixed)|null  $onProgress  Return false to pause after the current object.
     */
    public function download(
        ExportManifestData $manifest,
        string $destinationDir,
        Closure $refetch,
        ?Closure $onProgress = null,
    ): ExportDownloadOutcome {
        // Re-fetches splice fresh URLs in here, so later objects use them without restarting the loop.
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

            if ($onProgress instanceof Closure) {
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
     * @param  array<string, string>  $urlMap  Updated in place on re-fetch.
     * @param  Closure(): ExportManifestData  $refetch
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
     * Manifest keys come from the server and must never write outside the destination.
     *
     * @throws UnsafeExportKeyException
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

        // Resolve the deepest existing ancestor, not the parent. For `link/sub/file` the parent
        // does not exist yet, so realpath() fails and a symlinked `link` that escapes would pass.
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

    private function backoffMs(int $attempt): int
    {
        return (int) min($this->retryBaseMs * (2 ** ($attempt - 1)), $this->maxBackoffMs);
    }
}
