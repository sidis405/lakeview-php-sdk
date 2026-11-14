<?php

declare(strict_types=1);

namespace Lakeview\Sdk;

use Lakeview\Sdk\Exceptions\ApiExceptionFactory;
use Lakeview\Sdk\Retry\RealSleeper;
use Lakeview\Sdk\Retry\Sleeper;
use Saloon\Contracts\Authenticator;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Auth\TokenAuthenticator;
use Saloon\Http\Connector;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Throwable;

class LakeviewConnector extends Connector
{
    /** Clamps the server's retry delay so a hostile server cannot force an unbounded sleep. */
    private const int MAX_RETRY_AFTER_SECONDS = 300;

    public ?int $tries = 3;

    public ?int $retryInterval = 250;

    public ?bool $useExponentialBackoff = true;

    /** The consumer owns the error envelope: a final 401 or 422 comes back as a Response, not an exception. */
    public ?bool $throwOnMaxTries = false;

    protected Sleeper $sleeper;

    public function __construct(
        protected string $baseUrl,
        protected ?string $token = null,
        ?int $tries = null,
        ?int $retryInterval = null,
        ?Sleeper $sleeper = null,
    ) {
        if ($tries !== null) {
            $this->tries = $tries;
        }

        if ($retryInterval !== null) {
            $this->retryInterval = $retryInterval;
        }

        $this->sleeper = $sleeper ?? new RealSleeper;
    }

    public function resolveBaseUrl(): string
    {
        return rtrim($this->baseUrl, '/');
    }

    /** Even a body with no recognizable `code` maps to a typed fallback, never Saloon's generic RequestException. */
    public function getRequestException(Response $response, ?Throwable $senderException): ?Throwable
    {
        return ApiExceptionFactory::fromResponse($response, $senderException);
    }

    /**
     * The server's `meta.retryable` wins; the 429/5xx heuristic only applies when the body has none.
     * Saloon fixes its backoff interval once per send loop, so a server-requested delay is slept here.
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

            if ($retryAfterSeconds !== null && $retryAfterSeconds > 0) {
                $this->sleeper->sleep(min($retryAfterSeconds, self::MAX_RETRY_AFTER_SECONDS) * 1000);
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
