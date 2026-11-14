<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Exception\GuzzleException;
use RuntimeException;

class GuzzleStorageGetSender implements StorageGetSender
{
    use ScrubsPresignedUrls;

    public const DEFAULT_CONNECT_TIMEOUT = 10.0;

    /** Generous because objects can be large. A stalled transfer surfaces as a retryable timeout. */
    public const DEFAULT_TRANSFER_TIMEOUT = 300.0;

    public function __construct(
        private readonly Client $client = new Client,
        private readonly float $connectTimeout = self::DEFAULT_CONNECT_TIMEOUT,
        private readonly float $transferTimeout = self::DEFAULT_TRANSFER_TIMEOUT,
    ) {}

    public function download(string $url, string $destinationPath): int
    {
        $dir = dirname($destinationPath);

        if (! is_dir($dir) && ! mkdir($dir, 0755, recursive: true) && ! is_dir($dir)) {
            throw new RuntimeException("Could not create destination directory {$dir}.");
        }

        // The query string is a live credential. Keep it out of exception text a consumer might log.
        $safeUrl = $this->scrubPresignedUrl($url);

        try {
            $guzzleResponse = $this->client->request('GET', $url, [
                'sink' => $destinationPath,
                'connect_timeout' => $this->connectTimeout,
                'timeout' => $this->transferTimeout,
                // The presigned URL is the credential; a redirect would replay it to another host.
                'allow_redirects' => false,
            ]);
        } catch (BadResponseException $exception) {
            @unlink($destinationPath);

            $status = $exception->getResponse()->getStatusCode();

            throw new StorageGetException(
                "Storage GET from {$safeUrl} failed with HTTP {$status}.",
                status: $status,
            );
        } catch (GuzzleException $exception) {
            @unlink($destinationPath);

            throw new StorageGetException(
                "Storage GET from {$safeUrl} failed before a response was received (".$exception::class.').',
            );
        }

        $written = (int) filesize($destinationPath);
        $declared = $guzzleResponse->getHeaderLine('Content-Length');

        if ($declared !== '' && $written !== (int) $declared) {
            @unlink($destinationPath);

            // No status means retryable, so the downloader retries a mid-stream TCP drop.
            throw new StorageGetException(
                "Storage GET from {$safeUrl} was truncated: Content-Length declared {$declared} bytes but {$written} were written.",
            );
        }

        return $written;
    }
}
