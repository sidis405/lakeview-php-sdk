<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

use Psr\Http\Message\StreamInterface;

/** Kept off the API connector: parts go straight to presigned storage as raw streamed bytes. */
interface StoragePutSender
{
    /**
     * `$body` is a window over this part's byte range so the file is never held in memory.
     * Returns the ETag verbatim for the finalize manifest.
     *
     * @throws StoragePutException Also on a blank or missing ETag.
     */
    public function upload(string $url, StreamInterface $body, int $contentLength): string;
}
