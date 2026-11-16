<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use Lakeview\Sdk\Data\CostEnvelopeData;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Response;
use Throwable;

abstract class LakeviewRequestException extends RequestException
{
    /** Null when the class has no fixed category; the server's `meta.category` is used instead. */
    public const ?string CATEGORY = null;

    /**
     * @param  string  $errorCode  Empty when the body carried none.
     * @param  bool  $retryable  Whether this error code is worth retrying, from the SDK's own table.
     *                           It ignores the server's `meta.retryable`, and is false for an unknown code.
     * @param  ?CostEnvelopeData  $cost  The cost estimate the server sends with a quota or budget denial.
     *                                   Null when the body carries none, or one the SDK can't read.
     */
    public function __construct(
        Response $response,
        public readonly string $errorCode,
        public readonly ?string $category,
        public readonly ?string $title,
        public readonly ?string $detail,
        public readonly ?string $remediation,
        public readonly bool $retryable,
        public readonly ?int $retryAfterSeconds,
        public readonly ?string $docsUrl,
        ?Throwable $previous = null,
        public readonly ?CostEnvelopeData $cost = null,
    ) {
        parent::__construct($response, null, 0, $previous);
    }
}
