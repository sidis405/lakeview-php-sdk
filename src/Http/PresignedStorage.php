<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

use Closure;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\StreamInterface;
use RuntimeException;

/**
 * Transfers against presigned storage URLs. The query string is a live credential, so it
 * never reaches exception text, and a transport exception is never chained as `previous`
 * because its message carries the full URL.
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
    public static function put(string $url, StreamInterface $body, int $contentLength): string
    {
        $safeUrl = self::scrub($url);

        try {
            $response = self::unobserved(static fn (): Response => self::request()
                ->withHeaders(['Content-Length' => (string) $contentLength])
                ->withBody($body, 'application/octet-stream')
                ->put($url));
        } catch (ConnectionException|TransferException $exception) {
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
     * Returns the bytes written. A failed or truncated transfer leaves no partial file behind.
     *
     * @throws StorageGetException
     */
    public static function get(string $url, string $destinationPath): int
    {
        $dir = dirname($destinationPath);

        if (! is_dir($dir) && ! mkdir($dir, 0755, recursive: true) && ! is_dir($dir)) {
            throw new RuntimeException("Could not create destination directory {$dir}.");
        }

        $safeUrl = self::scrub($url);

        try {
            $response = self::unobserved(static fn (): Response => self::request()
                ->sink($destinationPath)
                ->get($url));
        } catch (ConnectionException|TransferException $exception) {
            @unlink($destinationPath);

            throw new StorageGetException(
                "Storage GET from {$safeUrl} failed before a response was received (".$exception::class.').',
            );
        }

        if ($response->failed()) {
            @unlink($destinationPath);

            throw new StorageGetException(
                "Storage GET from {$safeUrl} failed with HTTP {$response->status()}.",
                status: $response->status(),
            );
        }

        clearstatcache(true, $destinationPath);
        $written = (int) filesize($destinationPath);
        $declared = $response->header('Content-Length');

        if ($declared !== '' && $written !== (int) $declared) {
            @unlink($destinationPath);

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
    private static function scrub(string $url): string
    {
        return (parse_url($url, PHP_URL_SCHEME) ?? '')
            .'://'.(parse_url($url, PHP_URL_HOST) ?? '')
            .(parse_url($url, PHP_URL_PATH) ?? '');
    }
}
