<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

use Psr\Http\Message\StreamInterface;

/**
 * The seam that PUTs a single part's bytes straight to object storage.
 *
 * Part uploads do not ride the Saloon `/api/v1` connector: they go directly to
 * the presigned storage URL, carry raw bytes (not JSON:API), and must stream
 * rather than buffer. This dedicated sender keeps that path out of the API
 * connector and lets tests substitute an in-memory fake.
 */
interface StoragePutSender
{
    /**
     * PUT the part body to the presigned URL and return the storage ETag.
     *
     * `$body` is a windowed stream over just this part's byte range, so the
     * whole file is never held in memory. The ETag comes back in the response
     * `ETag` header and is returned verbatim for the finalize manifest.
     *
     * Any failure — including a blank or missing ETag — is raised as a
     * {@see StoragePutException} carrying the HTTP status (or `null` for a
     * transport fault) so the caller can classify retryability.
     */
    public function upload(string $url, StreamInterface $body, int $contentLength): string;
}
