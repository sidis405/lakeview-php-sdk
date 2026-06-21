<?php

declare(strict_types=1);

namespace Lakeview\Sdk;

use Saloon\Contracts\Authenticator;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Auth\TokenAuthenticator;
use Saloon\Http\Connector;
use Saloon\Http\Request;

/**
 * Module A: the Saloon transport boundary for the Lakeview `/api/v1` surface.
 *
 * Every request to the public API flows through this connector. It pins the three
 * things the contract requires of a caller: the versioned base URL, the Sanctum
 * personal access token presented as a Bearer credential, and the JSON:API media type.
 * It also carries the global retry posture so a transient transport failure or an
 * overloaded API does not surface as a hard error to the consumer.
 */
class LakeviewConnector extends Connector
{
    /**
     * Retry a failed send up to this many times before giving up.
     */
    public ?int $tries = 3;

    /**
     * Wait this many milliseconds between retries.
     */
    public ?int $retryInterval = 250;

    /**
     * Double the wait after each attempt so a struggling API is not hammered.
     */
    public ?bool $useExponentialBackoff = true;

    /**
     * Once retries are exhausted (or a failure is non-retryable), return the failed
     * Saloon Response instead of throwing. The consumer owns the error envelope: a
     * 4xx like 401 or 422 comes back as a Response to read, not an exception to catch.
     */
    public ?bool $throwOnMaxTries = false;

    public function __construct(
        protected string $baseUrl,
        protected ?string $token = null,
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
     * The versioned base URL, e.g. `https://withlakeview.com/api/v1`. Request
     * endpoints are resolved relative to this, so an agent pinned to v1 is never
     * silently promoted onto a future breaking version.
     */
    public function resolveBaseUrl(): string
    {
        return rtrim($this->baseUrl, '/');
    }

    /**
     * Present the Sanctum personal access token as a Bearer credential. A connector
     * built without a token sends unauthenticated and lets the API return 401.
     */
    protected function defaultAuth(): ?Authenticator
    {
        if ($this->token === null || $this->token === '') {
            return null;
        }

        return new TokenAuthenticator($this->token);
    }

    /**
     * The JSON:API media type the `/api/v1` surface speaks.
     *
     * @return array<string, string>
     */
    protected function defaultHeaders(): array
    {
        return [
            'Accept' => 'application/vnd.api+json',
        ];
    }

    /**
     * Retry only failures that a retry can plausibly recover: transport-level
     * faults (DNS, connection reset) and the API signalling it is overloaded
     * (429) or briefly unavailable (5xx). A 4xx is the caller's problem (bad
     * token, validation, not found) and retrying it only wastes attempts.
     */
    public function handleRetry(FatalRequestException|RequestException $exception, Request $request): bool
    {
        if ($exception instanceof FatalRequestException) {
            return true;
        }

        $status = $exception->getResponse()->status();

        return $status === 429 || $status >= 500;
    }
}
