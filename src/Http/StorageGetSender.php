<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

/** Kept off the API connector: downloads go straight to presigned storage and must stream to disk. */
interface StorageGetSender
{
    /**
     * Returns the bytes written.
     *
     * @throws StorageGetException
     */
    public function download(string $url, string $destinationPath): int;
}
