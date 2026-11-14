<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Tests\Support;

use Lakeview\Sdk\Http\StoragePutException;
use Lakeview\Sdk\Http\StoragePutSender;
use Psr\Http\Message\StreamInterface;

/**
 * An in-memory StoragePutSender standing in for object storage. It records each
 * successful PUT (URL, declared length, the bytes it actually received, and the
 * stream type) and can be scripted to throw a configured number of times per
 * URL so retry behavior is observable. It throws the same {@see StoragePutException}
 * the real sender raises, carrying `$failureStatus` so the uploader's retry
 * classification (transient vs. fail-fast) is exercised faithfully. The synthetic
 * ETag is sequential, which — because parts upload in order and only successful
 * PUTs are recorded — matches part order.
 */
class FakeStoragePutSender implements StoragePutSender
{
    /** @var list<array{url: string, contentLength: int, content: string, streamClass: class-string, streamSize: int|null}> */
    public array $calls = [];

    public int $attempts = 0;

    /**
     * @param  array<string, int>  $failuresByUrl  Remaining failures to throw, keyed by URL.
     * @param  int|null  $failureStatus  HTTP status carried by each thrown failure: 5xx/408/429/null is transient (retried), other 4xx fails fast.
     */
    public function __construct(
        private array $failuresByUrl = [],
        private readonly ?int $failureStatus = 503,
    ) {}

    public function upload(string $url, StreamInterface $body, int $contentLength): string
    {
        $this->attempts++;

        if (($this->failuresByUrl[$url] ?? 0) > 0) {
            $this->failuresByUrl[$url]--;

            throw new StoragePutException('scripted storage failure', status: $this->failureStatus);
        }

        $this->calls[] = [
            'url' => $url,
            'contentLength' => $contentLength,
            'content' => (string) $body,
            'streamClass' => $body::class,
            'streamSize' => $body->getSize(),
        ];

        return 'put-etag-'.count($this->calls);
    }
}
