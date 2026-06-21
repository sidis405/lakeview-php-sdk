<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

/**
 * The seam that streams an object's bytes from a presigned GET URL to a local file.
 *
 * Object downloads do not ride the Saloon `/api/v1` connector: they go directly
 * to the presigned storage URL, carry no JSON body, and must stream to disk rather
 * than buffer in memory. This dedicated sender keeps that path out of the API
 * connector and lets tests substitute an in-memory fake.
 */
interface StorageGetSender
{
    /**
     * Stream the object at the presigned URL to the local destination path and
     * return the number of bytes written.
     *
     * The caller is responsible for ensuring the destination directory exists
     * before calling (or the implementation creates it — see {@see GuzzleStorageGetSender}).
     *
     * Any failure is raised as a {@see StorageGetException} carrying the HTTP
     * status (or `null` for a transport fault) so the caller can classify the
     * failure as a transient retry, an expired URL (→ manifest re-fetch), or a
     * permanent error.
     */
    public function download(string $url, string $destinationPath): int;
}
