<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\StreamInterface;

/**
 * The ETag is returned verbatim, quotes included, because finalize expects exactly what
 * storage gave back. A blank ETag is a failure: a manifest built from it would silently corrupt.
 */
class GuzzleStoragePutSender implements StoragePutSender
{
    use ScrubsPresignedUrls;

    public const DEFAULT_CONNECT_TIMEOUT = 10.0;

    /** Generous because parts can be large. A stalled transfer surfaces as a retryable timeout. */
    public const DEFAULT_TRANSFER_TIMEOUT = 300.0;

    public function __construct(
        private readonly Client $client = new Client,
        private readonly float $connectTimeout = self::DEFAULT_CONNECT_TIMEOUT,
        private readonly float $transferTimeout = self::DEFAULT_TRANSFER_TIMEOUT,
    ) {}

    public function upload(string $url, StreamInterface $body, int $contentLength): string
    {
        // The query string is a live credential. Keep it out of exception text a consumer might log.
        $safeUrl = $this->scrubPresignedUrl($url);

        try {
            $response = $this->client->request('PUT', $url, [
                'body' => $body,
                'headers' => [
                    'Content-Length' => $contentLength,
                ],
                'connect_timeout' => $this->connectTimeout,
                'timeout' => $this->transferTimeout,
                // The presigned URL is the credential; a redirect would replay it to another host.
                'allow_redirects' => false,
            ]);
        } catch (BadResponseException $exception) {
            $status = $exception->getResponse()->getStatusCode();

            throw new StoragePutException(
                "Storage PUT to {$safeUrl} failed with HTTP {$status}.",
                status: $status,
            );
        } catch (GuzzleException $exception) {
            throw new StoragePutException(
                "Storage PUT to {$safeUrl} failed before a response was received (".$exception::class.').',
            );
        }

        $etag = $response->getHeaderLine('ETag');

        if ($etag === '') {
            throw new StoragePutException(
                "Storage PUT to {$safeUrl} returned no ETag header; the finalize manifest cannot be built from it.",
                status: $response->getStatusCode(),
            );
        }

        return $etag;
    }
}
