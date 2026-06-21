<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

use GuzzleHttp\Client;
use Psr\Http\Message\StreamInterface;

/**
 * The default {@see StoragePutSender}, backed by Guzzle (already present as
 * Saloon's transport, so no new dependency).
 *
 * It streams the part body with an explicit `Content-Length` and returns the
 * `ETag` response header verbatim — storage returns it quoted and the finalize
 * manifest expects exactly what storage gave back.
 */
class GuzzleStoragePutSender implements StoragePutSender
{
    public function __construct(private readonly Client $client = new Client) {}

    public function upload(string $url, StreamInterface $body, int $contentLength): string
    {
        $response = $this->client->request('PUT', $url, [
            'body' => $body,
            'headers' => [
                'Content-Length' => $contentLength,
            ],
        ]);

        return $response->getHeaderLine('ETag');
    }
}
