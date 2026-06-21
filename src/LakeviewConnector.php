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

    /**
     * The longest server-requested delay the connector will actually sleep before a
     * retry. A misbehaving or hostile server cannot force an unbounded blocking
     * sleep: a larger `retry_after_seconds` is clamped to this ceiling.
     */
    private const MAX_RETRY_AFTER_SECONDS = 300;

    /**
     * The seam the connector waits through to honor a server-requested retry delay.
     * Defaults to a real wall-clock pause; a test substitutes a recorder.
     */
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
     * Map a failed response to its distinct typed exception from the
     * {@see ApiExceptionFactory} taxonomy, hydrated with the agent-grade members the
     * server emits. A body with no recognizable `code` still returns a typed
     * fallback, so a caller of `$response->toException()` or `$response->throw()`
     * never sees Saloon's generic {@see RequestException}.
     */
    public function getRequestException(Response $response, ?Throwable $senderException): ?Throwable
    {
        return ApiExceptionFactory::fromResponse($response, $senderException);
    }

    /**
     * Retry a failure a retry can plausibly recover. A transport-level fault (DNS,
     * connection reset) always retries. Otherwise the server's own `meta.retryable`
     * verdict decides; when the body carries none, fall back to the status heuristic
     * (the API signalling it is overloaded at 429 or briefly unavailable at 5xx).
     *
     * When the server requested a delay (`meta.retry_after_seconds` or a `Retry-After`
     * header), wait at least that long through the sleeper before allowing the next
     * attempt. Saloon's own back-off interval is captured once at the top of its send
     * loop and cannot be raised per attempt, so this seam is how the server's minimum
     * delay is honored on top of it. The honored delay is clamped to
     * {@see self::MAX_RETRY_AFTER_SECONDS} so a misbehaving server cannot force an
     * unbounded blocking sleep; a non-positive requested delay is not slept at all.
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
                $this->sleeper->sleep(min($retryAfterSeconds, self::MAX_RETRY_AFTER_SECONDS));
            }
        }

        return $shouldRetry;
    }
}
