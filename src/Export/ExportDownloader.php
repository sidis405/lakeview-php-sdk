<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Export;

use Closure;
use Lakeview\Sdk\Concerns\BacksOffExponentially;
use Lakeview\Sdk\Data\ExportManifestData;
use Lakeview\Sdk\Http\PresignedStorage;
use Lakeview\Sdk\Http\StorageGetException;
use RuntimeException;
use SensitiveParameter;

/**
 * A long download can outlive its presigned URLs, and storage then answers 403.
 * On a 403 we ask `$refetch` for freshly signed URLs and try the current object again.
 * Each re-fetch starts the attempt count over, so one object gets at most
 * `MAX_ATTEMPTS × (MAX_REFETCHES_PER_OBJECT + 1)` attempts.
 */
final class ExportDownloader
{
    use BacksOffExponentially;

    /** Caps the re-fetches per object, so storage that always answers 403 can't keep us re-fetching forever. */
    private const int MAX_REFETCHES_PER_OBJECT = 2;

    /**
     * @param  Closure(): ExportManifestData  $refetch  Returns the manifest again, with freshly signed URLs.
     * @param  (Closure(ExportDownloadProgress): mixed)|null  $onProgress  Return false to pause after the current object.
     */
    public function download(
        ExportManifestData $manifest,
        string $destinationDir,
        Closure $refetch,
        ?Closure $onProgress = null,
    ): ExportDownloadOutcome {
        // A re-fetch replaces this map, so later objects use the re-signed URLs too.
        $urls = $manifest->urlsByKey();

        $downloadedKeys = [];
        $bytesDownloaded = 0;
        $totalObjects = count($manifest->objects);

        // The safety check compares real paths, so the folder has to exist before the first key is checked.
        if (! is_dir($destinationDir) && ! mkdir($destinationDir, 0755, recursive: true) && ! is_dir($destinationDir)) {
            throw new RuntimeException("Could not create the destination folder '{$destinationDir}'.");
        }

        $localPaths = $this->localPathsFor($manifest, $destinationDir);

        foreach ($manifest->objects as $object) {
            ['bytes' => $bytes, 'urls' => $urls] = $this->downloadWithRetry($object->key, $localPaths[$object->key], $urls, $refetch);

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
     * Checks every key before the first download, so a manifest with one unsafe key writes nothing at all.
     *
     * @return array<string, string> Local path by object key.
     *
     * @throws UnsafeExportKeyException
     */
    private function localPathsFor(ExportManifestData $manifest, string $destinationDir): array
    {
        $localPaths = [];

        foreach ($manifest->objects as $object) {
            $localPaths[$object->key] = $this->resolveLocalPath($destinationDir, $object->key);
        }

        return $localPaths;
    }

    /**
     * @param  array<string, string>  $urls  Presigned URL by object key.
     * @param  Closure(): ExportManifestData  $refetch
     * @return array{bytes: int, urls: array<string, string>} The URL map is the re-fetched one if the URLs expired.
     */
    private function downloadWithRetry(
        string $key,
        string $localPath,
        #[SensitiveParameter] array $urls,
        Closure $refetch,
    ): array {
        for ($refetches = 0; ; $refetches++) {
            // Every key is in the first map; only a re-fetched manifest can drop one.
            $url = $urls[$key] ?? throw new RuntimeException(
                "Object '{$key}' is no longer present in the re-fetched manifest."
            );

            try {
                $bytes = $this->retryingStorage(static fn (): int => PresignedStorage::get($url, $localPath));

                return ['bytes' => $bytes, 'urls' => $urls];
            } catch (StorageGetException $exception) {
                if (! $exception->isExpired() || $refetches >= self::MAX_REFETCHES_PER_OBJECT) {
                    throw $exception;
                }

                $urls = ($refetch)()->urlsByKey();
            }
        }
    }

    /**
     * Object keys come from the server, so a hostile key such as `../../.bashrc` must
     * never write outside `$destinationDir`.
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

        // Resolve the deepest folder that already exists, not just the parent. For `link/sub/file`,
        // `link/sub` doesn't exist yet, so realpath() on it fails. Checking only the parent would
        // then let through a symlink `link` that points outside the destination.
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
}
