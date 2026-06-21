<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Response;
use Throwable;

/**
 * The base of the typed exception hierarchy raised off a `/api/v1` JSON:API error
 * document. It mirrors the agent-grade members the server emits on the first error
 * object (`errors.0`) so a caller branches on the exception type and reads the
 * recovery hints without re-parsing the body.
 *
 * One distinct subclass exists per `code` in the public API error taxonomy, so
 * a caller can `catch` a specific failure (e.g. {@see RateLimitedException}) or a
 * whole category through the intermediate base (e.g. {@see QuotaException}).
 *
 * Because it extends Saloon's {@see RequestException}, {@see getResponse()} still
 * returns the underlying response so the caller can reach the raw status and body.
 */
abstract class LakeviewRequestException extends RequestException
{
    /**
     * @param  Response  $response  The failed response this exception was mapped from.
     * @param  string  $errorCode  The taxonomy `code` (e.g. `rate_limited`); empty when the body carried none.
     * @param  ?string  $category  The coarse `meta.category` an agent branches on without enumerating every code.
     * @param  ?string  $title  The stable human `title` for the code.
     * @param  ?string  $detail  The instance-specific `detail`, when the server supplied one.
     * @param  ?string  $remediation  The actionable `meta.remediation` hint.
     * @param  bool  $retryable  Whether the error CODE is intrinsically retryable per the API taxonomy, not whether the server happened to emit `meta.retryable`. False for an unknown code.
     * @param  ?int  $retryAfterSeconds  The server-requested minimum wait (`meta.retry_after_seconds` or `Retry-After`), when known.
     * @param  ?string  $docsUrl  The `links.about` documentation URL for the code.
     * @param  ?Throwable  $previous  The underlying transport (sender) exception, preserved as the cause chain.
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
