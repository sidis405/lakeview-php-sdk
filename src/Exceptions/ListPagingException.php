<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use Saloon\Http\Response;

/**
 * A list's paging fields point somewhere the walk can never finish: an empty or
 * repeated cursor, or an empty page before the last one. Throwing here stops the SDK
 * from requesting pages without end, and from returning a list with pages missing.
 * An empty page is retryable: a row deleted while the server answers can leave one,
 * and reading the list again may succeed. Reading it again is the caller's choice.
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
