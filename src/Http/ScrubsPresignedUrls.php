<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

trait ScrubsPresignedUrls
{
    /**
     * Reduce a presigned storage URL to scheme://host/path for use in error text.
     *
     * The query string of a presigned URL is a live credential (X-Amz-Signature,
     * X-Amz-Credential, expiry). Dropping it means a failed transfer whose
     * exception a consumer logs never carries a usable URL that would let a
     * log reader overwrite or read the object within the signature's window.
     */
    private function scrubPresignedUrl(string $url): string
    {
        return (parse_url($url, PHP_URL_SCHEME) ?? '')
            .'://'.(parse_url($url, PHP_URL_HOST) ?? '')
            .(parse_url($url, PHP_URL_PATH) ?? '');
    }
}
