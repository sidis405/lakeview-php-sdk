<?php

declare(strict_types=1);

namespace Lakeview\Sdk;

use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Lakeview\Sdk\Concerns\PausesWithJitter;
use Lakeview\Sdk\Exceptions\ApiExceptionFactory;
use Saloon\Contracts\Authenticator;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Auth\TokenAuthenticator;
use Saloon\Http\Connector;
use Saloon\Http\PendingRequest;
use Saloon\Http\Request;
use Saloon\Http\Response;
use SensitiveParameter;
use Throwable;

final class LakeviewConnector extends Connector
{
    use PausesWithJitter;

    public ?int $tries = 3;

    public ?int $retryInterval = 250;

    public ?bool $useExponentialBackoff = true;

    /**
     * An error response that won't be retried again comes back as a Response, not an exception.
     * Every resource calls `throw()` on it to raise the typed exception. A request that
     * got no response at all still throws Saloon's FatalRequestException.
     */
    public ?bool $throwOnMaxTries = false;

    public function __construct(
        protected string $baseUrl,
        #[SensitiveParameter] protected ?string $token = null,
        ?int $tries = null,
        ?int $retryInterval = null,
    ) {
        if ($tries !== null) {
            $this->tries = $tries;
        }

        if ($retryInterval !== null) {
            $this->retryInterval = $retryInterval;
        }
    }

    /**
     * Sends `trace_id` from the caller's Laravel Context, read as each request goes out.
     * A `trace_id` that is missing, null, empty or not a string gets a fresh ULID, stored in Context
     * before sending. Storing it means a retry and the caller's own log lines carry the same id.
     */
    public function boot(PendingRequest $pendingRequest): void
    {
        $traceId = Context::get('trace_id');

        if (! is_string($traceId) || $traceId === '') {
            $traceId = (string) Str::ulid();
            Context::add('trace_id', $traceId);
        }

        $pendingRequest->headers()->add('X-Trace-Id', $traceId);
    }

    public function resolveBaseUrl(): string
    {
        return rtrim($this->baseUrl, '/');
    }

    /**
     * Every error response becomes one of our typed exceptions, never Saloon's generic
     * RequestException. That holds even when the body has no known `code`.
     */
    public function getRequestException(Response $response, ?Throwable $senderException): Throwable
    {
        return ApiExceptionFactory::fromResponse($response, $senderException);
    }

    /**
     * Retries when the body's `meta.retryable` says so. A body without it is retried on a 429 or any 5xx.
     * Saloon sets its backoff once, before the first attempt, so it can't follow the delay the
     * server asks for in a response. We sleep that delay here instead.
     */
    public function handleRetry(FatalRequestException|RequestException $exception, Request $request): bool
    {
        if ($exception instanceof FatalRequestException) {
            return true;
        }

        $response = $exception->getResponse();

        $shouldRetry = ApiExceptionFactory::retryable($response)
            ?? ($response->status() === 429 || $response->status() >= 500);

        if ($shouldRetry) {
            $retryAfterSeconds = ApiExceptionFactory::retryAfterSeconds($response);

            if ($retryAfterSeconds !== null) {
                $this->pause($retryAfterSeconds * 1000);
            }
        }

        return $shouldRetry;
    }

    /** Without a token the request goes out unauthenticated and the API answers 401. */
    protected function defaultAuth(): ?Authenticator
    {
        if ($this->token === null || $this->token === '') {
            return null;
        }

        return new TokenAuthenticator($this->token);
    }

    /** @return array<string, string> */
    protected function defaultHeaders(): array
    {
        return [
            'Accept' => 'application/vnd.api+json',
        ];
    }
}
