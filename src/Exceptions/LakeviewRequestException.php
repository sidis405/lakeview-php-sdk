<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use Lakeview\Sdk\Data\CostEnvelopeData;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Response;
use Throwable;

abstract class LakeviewRequestException extends RequestException
{
    /** The category when the error body carries no `meta.category`; null when the class has none. */
    public const ?string CATEGORY = null;

    /**
     * The id to quote to Lakeview support: it finds this request in Lakeview's logs. It is
     * the `X-Trace-Id` Lakeview answered with, or the one the request was sent with when
     * the answer carries none.
     */
    public readonly ?string $traceId;

    /**
     * @param  string  $errorCode  Empty when the body carried none.
     * @param  bool  $retryable  The server's `meta.retryable`; without it, true only for a 429 or a 5xx.
     *                           An exception the SDK raises on a successful response decides it itself.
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

        $answered = $response->header('X-Trace-Id');
        $sent = $response->getPendingRequest()->headers()->get('X-Trace-Id');
        $this->traceId = is_string($answered) && $answered !== '' ? $answered : (is_string($sent) ? $sent : null);
        $this->message = $this->withTraceId($this->message);
    }

    /** Ends every message with the trace id, so a logged error is enough for a support request. */
    protected function withTraceId(string $message): string
    {
        return $this->traceId === null ? $message : "{$message} (trace id {$this->traceId})";
    }
}
