<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\StreamInterface;

/**
 * The default {@see StoragePutSender}, backed by Guzzle (already present as
 * Saloon's transport, so no new dependency).
 *
 * It streams the part body with an explicit `Content-Length` and returns the
 * `ETag` response header verbatim — storage returns it quoted and the finalize
 * manifest expects exactly what storage gave back. Every failure is surfaced as
 * a {@see StoragePutException} carrying the HTTP status (or `null` for a
 * transport fault) so the uploader can classify retryability. A response with a
 * blank or missing ETag is treated as a failure: a finalize manifest assembled
 * from empty ETags would silently corrupt.
 */
class GuzzleStoragePutSender implements StoragePutSender
{
    use ScrubsPresignedUrls;

    /**
     * Seconds to wait for the TCP connection to storage before giving up.
     */
    public const DEFAULT_CONNECT_TIMEOUT = 10.0;

    /**
     * Seconds to wait for a single part PUT to complete. Parts can be large, so
     * this is generous; a stalled transfer surfaces as a retryable timeout.
     */
    public const DEFAULT_TRANSFER_TIMEOUT = 300.0;

    public function __construct(
        private readonly Client $client = new Client,
        private readonly float $connectTimeout = self::DEFAULT_CONNECT_TIMEOUT,
        private readonly float $transferTimeout = self::DEFAULT_TRANSFER_TIMEOUT,
    ) {}

    public function upload(string $url, StreamInterface $body, int $contentLength): string
    {
        // Never let the presigned query string (a live credential) reach exception
        // text or the chained Guzzle exception a consumer might log.
        $safeUrl = $this->scrubPresignedUrl($url);

        try {
            $response = $this->client->request('PUT', $url, [
                'body' => $body,
                'headers' => [
                    'Content-Length' => $contentLength,
                ],
                'connect_timeout' => $this->connectTimeout,
                'timeout' => $this->transferTimeout,
                // The presigned URL is the only credential; this request carries no
                // auth header, so never follow a redirect that could replay it.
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
