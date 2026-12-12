<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use Closure;
use Saloon\Http\Response;

/**
 * A successful response left out, or sent as null, a field the API always sends.
 * Reading it as `''`, `0` or `false` instead would hand the caller a value the server
 * never stated. The server answered with a 2xx, so the request may have done its work:
 * read the resource again before sending a write a second time.
 */
final class MissingFieldException extends LakeviewRequestException
{
    public readonly string $field;

    public function __construct(Response $response, MissingWireFieldException $missing)
    {
        parent::__construct(
            response: $response,
            errorCode: '',
            category: null,
            title: null,
            detail: "The response has no value for `{$missing->field}`, which the API always sends.",
            remediation: null,
            retryable: false,
            retryAfterSeconds: null,
            docsUrl: null,
            previous: $missing,
        );

        $this->field = $missing->field;
        $this->message = "The response has no value for `{$missing->field}`, which the API always sends. The request may have succeeded on the server.".$this->traceIdSuffix();
    }

    /**
     * Runs a read of the response, and turns a missing field into this exception. Every
     * request that turns its response into a DTO reads through here. An error response
     * throws its own typed exception first: a 404 body has no `data.id`, and that must
     * not read as a success with a field missing.
     *
     * @internal
     *
     * @template T
     *
     * @param  Closure(): T  $read
     * @return T
     *
     * @throws self
     */
    public static function whileReading(Response $response, Closure $read): mixed
    {
        $response->throw();

        try {
            return $read();
        } catch (MissingWireFieldException $missing) {
            throw new self($response, $missing);
        }
    }
}
