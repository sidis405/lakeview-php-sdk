<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

use Closure;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\StreamInterface;
use RuntimeException;
use SensitiveParameter;
use Throwable;

/**
 * Transfers against presigned storage URLs. The query string is a live credential, so it
 * never reaches exception text, and no transport throwable is chained as `previous` or
 * allowed to escape, because its message and frames carry the full URL.
 *
 * @internal
 */
final class PresignedStorage
{
    private const float CONNECT_TIMEOUT = 10.0;

    /** Generous because objects can be large. A stalled transfer surfaces as a retryable timeout. */
    private const float TRANSFER_TIMEOUT = 300.0;

    /**
     * The ETag is returned verbatim, quotes included, because finalize expects exactly what
     * storage gave back. A blank ETag is a failure: a manifest built from it would silently corrupt.
     *
     * @throws StoragePutException
     */
    public static function put(#[SensitiveParameter] string $url, StreamInterface $body, int $contentLength): string
    {
        $safeUrl = self::scrub($url);

        try {
            $response = self::unobserved(static fn (): Response => self::request()
                ->withHeaders(['Content-Length' => (string) $contentLength])
                ->withBody($body, 'application/octet-stream')
                ->put($url));
        } catch (Throwable $exception) {
            throw new StoragePutException(
                "Storage PUT to {$safeUrl} failed before a response was received (".$exception::class.').',
            );
        }

        if ($response->failed()) {
            throw new StoragePutException(
                "Storage PUT to {$safeUrl} failed with HTTP {$response->status()}.",
                status: $response->status(),
            );
        }

        $etag = $response->header('ETag');

        if ($etag === '') {
            throw new StoragePutException(
                "Storage PUT to {$safeUrl} returned no ETag header; the finalize manifest cannot be built from it.",
                status: $response->status(),
            );
        }

        return $etag;
    }

    /**
     * Returns the bytes written. The body lands in a temp file beside the destination and is
     * renamed into place only once complete, so the destination is always either its previous
     * contents or the whole new object, and a symlink there is replaced rather than written through.
     *
     * @throws StorageGetException
     */
    public static function get(#[SensitiveParameter] string $url, string $destinationPath): int
    {
        $dir = dirname($destinationPath);

        if (! is_dir($dir) && ! mkdir($dir, 0755, recursive: true) && ! is_dir($dir)) {
            throw new RuntimeException("Could not create destination directory {$dir}.");
        }

        // tempnam() quietly falls back to the system temp dir when $dir is not writable, and a
        // rename from there is a cross-filesystem copy, not atomic. Only a sibling temp file will do.
        $tempPath = @tempnam($dir, '.lkv-');

        if ($tempPath === false || dirname($tempPath) !== realpath($dir)) {
            if ($tempPath !== false) {
                @unlink($tempPath);
            }

            throw new RuntimeException("Could not create a temp file in {$dir}.");
        }

        try {
            $written = self::download($url, $tempPath);

            // tempnam creates the file 0600; give it the mode a plain write would have.
            chmod($tempPath, 0666 & ~umask());

            // rename() warns as well as returning false; the exception below is the one the caller gets.
            if (! @rename($tempPath, $destinationPath)) {
                throw new RuntimeException("Could not move the download into {$destinationPath}.");
            }

            return $written;
        } finally {
            // After a successful rename the temp path is gone; this only cleans up a failure.
            @unlink($tempPath);
        }
    }

    /** @throws StorageGetException */
    private static function download(#[SensitiveParameter] string $url, string $tempPath): int
    {
        $safeUrl = self::scrub($url);

        try {
            $response = self::unobserved(static fn (): Response => self::request()
                ->sink($tempPath)
                ->get($url));
        } catch (Throwable $exception) {
            throw new StorageGetException(
                "Storage GET from {$safeUrl} failed before a response was received (".$exception::class.').',
            );
        }

        if ($response->failed()) {
            throw new StorageGetException(
                "Storage GET from {$safeUrl} failed with HTTP {$response->status()}.",
                status: $response->status(),
            );
        }

        clearstatcache(true, $tempPath);
        $written = (int) filesize($tempPath);
        $declared = $response->header('Content-Length');

        if ($declared !== '' && $written !== (int) $declared) {
            // No status means retryable, so the downloader retries a mid-stream TCP drop.
            throw new StorageGetException(
                "Storage GET from {$safeUrl} was truncated: Content-Length declared {$declared} bytes but {$written} were written.",
            );
        }

        return $written;
    }

    /**
     * Laravel's Http client hands every request, URL included, to event listeners (Telescope) and
     * global middleware (Nightwatch, Pulse), so the transfer runs with the factory's dispatcher,
     * global middleware and global options detached, as raw Guzzle did. The fakes and the recorder
     * live on the same factory and keep working. The request must be built inside the callback,
     * because global configuration is copied into it when it is created.
     *
     * @param  Closure(): Response  $send
     */
    private static function unobserved(Closure $send): Response
    {
        $factory = Http::getFacadeRoot();

        return Closure::bind(static function () use ($factory, $send): Response {
            $observers = [$factory->dispatcher, $factory->globalMiddleware, $factory->globalOptions];
            [$factory->dispatcher, $factory->globalMiddleware, $factory->globalOptions] = [null, [], []];

            try {
                return $send();
            } finally {
                [$factory->dispatcher, $factory->globalMiddleware, $factory->globalOptions] = $observers;
            }
        }, null, Factory::class)();
    }

    private static function request(): PendingRequest
    {
        // The presigned URL is the credential; a redirect would replay it to another host.
        return Http::withoutRedirecting()->withOptions([
            'connect_timeout' => self::CONNECT_TIMEOUT,
            'timeout' => self::TRANSFER_TIMEOUT,
        ]);
    }

    /** Keeps scheme, host and path, so a logged exception cannot be used to read or overwrite the object. */
    private static function scrub(#[SensitiveParameter] string $url): string
    {
        return (parse_url($url, PHP_URL_SCHEME) ?? '')
            .'://'.(parse_url($url, PHP_URL_HOST) ?? '')
            .(parse_url($url, PHP_URL_PATH) ?? '');
    }
}
