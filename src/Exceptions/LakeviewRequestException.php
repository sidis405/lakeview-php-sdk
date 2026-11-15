<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Response;
use Throwable;

abstract class LakeviewRequestException extends RequestException
{
    /** Null for a class with no fixed family: the server's `meta.category` is used instead. */
    public const ?string CATEGORY = null;

    /**
     * @param  string  $errorCode  Empty when the body carried none.
     * @param  bool  $retryable  The code's intrinsic retryability, not the server's `meta.retryable`. False for an unknown code.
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
    ) {
        parent::__construct($response, null, 0, $previous);
    }
}
