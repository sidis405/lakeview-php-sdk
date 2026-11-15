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
 * Uploads and downloads through presigned storage URLs. A URL's query string is a working
 * credential: whoever holds it can read or overwrite the object. So it never appears in
 * exception text. A transport error is never rethrown or chained as `previous` either,
 * because its message and stack frames carry the full URL.
 *
 * @internal
 */
final class PresignedStorage
{
    private const float CONNECT_TIMEOUT = 10.0;

    /** Long, because objects can be large. A transfer that stalls ends in a timeout, which the caller may retry. */
    private const float TRANSFER_TIMEOUT = 300.0;

    /**
     * Returns the ETag exactly as storage sent it, quotes included, because finalize expects
     * it unchanged. A blank ETag throws, because the finalize call needs a real ETag for every part.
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
     * Returns the bytes written. The body goes to a temp file in the destination's folder and is
     * renamed into place only once complete. So the destination always holds either its old
     * contents or the whole new object, and a symlink there is replaced, not written through.
     *
     * @throws StorageGetException
     */
    public static function get(#[SensitiveParameter] string $url, string $destinationPath): int
    {
        $dir = dirname($destinationPath);

        if (! is_dir($dir) && ! mkdir($dir, 0755, recursive: true) && ! is_dir($dir)) {
            throw new RuntimeException("Could not create destination directory {$dir}.");
        }

        // When $dir is not writable, tempnam() quietly uses the system temp dir instead. A rename
        // from there can cross filesystems, which copies the file instead of swapping it in at
        // once. So the temp file must sit in $dir itself.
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
            // Thrown without a status, which the downloader treats as retryable: a connection
            // that dropped mid-download gets another attempt.
            throw new StorageGetException(
                "Storage GET from {$safeUrl} was truncated: Content-Length declared {$declared} bytes but {$written} were written.",
            );
        }

        return $written;
    }

    /**
     * Laravel's Http client hands every request, URL included, to event listeners (Telescope) and
     * global middleware (Nightwatch, Pulse), which would record the credential. So the transfer
     * runs with the factory's event dispatcher, global middleware and global options removed.
     * `Http::fake()` and the request recorder live on the same factory, so tests still work.
     * Build the request inside `$send`: global settings are copied into a request when it is created.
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

    /** Keeps only scheme, host and path. Without the signed query, a logged URL can't be used to read or overwrite the object. */
    private static function scrub(#[SensitiveParameter] string $url): string
    {
        return (parse_url($url, PHP_URL_SCHEME) ?? '')
            .'://'.(parse_url($url, PHP_URL_HOST) ?? '')
            .(parse_url($url, PHP_URL_PATH) ?? '');
    }
}
