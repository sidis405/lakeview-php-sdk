<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

trait ScrubsPresignedUrls
{
    /**
     * The query string (X-Amz-Signature, X-Amz-Credential) is a live credential. Dropping it
     * stops a logged exception from letting a log reader read or overwrite the object.
     */
    private function scrubPresignedUrl(string $url): string
    {
        return (parse_url($url, PHP_URL_SCHEME) ?? '')
            .'://'.(parse_url($url, PHP_URL_HOST) ?? '')
            .(parse_url($url, PHP_URL_PATH) ?? '');
    }
}
