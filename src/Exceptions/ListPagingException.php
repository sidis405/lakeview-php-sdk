<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use Saloon\Http\Response;

/**
 * A list's paging fields point somewhere the walk can never finish: an empty or
 * repeated cursor, or an empty page before the last one. Throwing here stops the SDK
 * from requesting pages without end. It is not retryable: a server that sent these
 * paging fields will most likely send them again. The retryable cases are a
 * page-numbered list that kept getting shorter while it was read, or grew past twice
 * page 1's `last_page`: a later read can see the list whole.
 */
final class ListPagingException extends LakeviewRequestException
{
    public function __construct(Response $response, string $detail, bool $retryable = false)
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

        $this->message = $detail.$this->traceIdSuffix();
    }
}
