<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use Saloon\Http\Response;

/**
 * A list's paging fields point somewhere the walk can never finish: an empty or
 * repeated cursor, or an empty page before the last one. Throwing here stops the SDK
 * from requesting pages without end, and from returning a list with pages missing.
 * An empty page is retryable: rows deleted while the list is read leave one, and
 * reading the list again then succeeds.
 */
final class ListPagingException extends LakeviewRequestException
{
    public function __construct(Response $response, string $detail, bool $retryable)
    {
        parent::__construct(
            response: $response,
            errorCode: '',
            category: null,
            title: null,
            detail: $detail,
            remediation: null,
            retryable: $retryable,
            retryAfterSeconds: null,
            docsUrl: null,
        );

        $this->message = $detail;
    }
}
