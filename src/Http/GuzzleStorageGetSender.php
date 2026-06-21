<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Exception\GuzzleException;

/**
 * The default {@see StorageGetSender}, backed by Guzzle (already present as
 * Saloon's transport, so no new dependency).
 *
 * It streams the object body directly to a local file via Guzzle's `sink` option,
 * so bytes never accumulate in memory. The presigned URL is the only credential,
 * so redirects are disabled to prevent replaying it to an unintended host. Every
 * failure is surfaced as a {@see StorageGetException} carrying the HTTP status
 * (or `null` for a transport fault) so the downloader can classify retryability.
 */
class GuzzleStorageGetSender implements StorageGetSender
{
    /**
     * Seconds to wait for the TCP connection to storage before giving up.
     */
    public const DEFAULT_CONNECT_TIMEOUT = 10.0;

    /**
     * Seconds to wait for the full object to download. Objects can be large, so
     * this is generous; a stalled transfer surfaces as a retryable timeout.
     */
    public const DEFAULT_TRANSFER_TIMEOUT = 300.0;

    public function __construct(
        private readonly Client $client = new Client,
        private readonly float $connectTimeout = self::DEFAULT_CONNECT_TIMEOUT,
        private readonly float $transferTimeout = self::DEFAULT_TRANSFER_TIMEOUT,
    ) {}

    public function download(string $url, string $destinationPath): int
    {
        $dir = dirname($destinationPath);

        if (! is_dir($dir)) {
            mkdir($dir, 0755, recursive: true);
        }

        try {
            $this->client->request('GET', $url, [
                'sink' => $destinationPath,
                'connect_timeout' => $this->connectTimeout,
                'timeout' => $this->transferTimeout,
                // The presigned URL is the only credential; this request carries no
                // auth header, so never follow a redirect that could replay it.
                'allow_redirects' => false,
            ]);
        } catch (BadResponseException $exception) {
            // Remove a partial download so a stale file is not left behind.
            @unlink($destinationPath);

            $status = $exception->getResponse()->getStatusCode();

            throw new StorageGetException(
                "Storage GET from {$url} failed with HTTP {$status}.",
                status: $status,
                previous: $exception,
            );
        } catch (GuzzleException $exception) {
            @unlink($destinationPath);

            throw new StorageGetException(
                "Storage GET from {$url} failed before a response was received.",
                previous: $exception,
            );
        }

        return (int) filesize($destinationPath);
    }
}
