<?php

declare(strict_types=1);

namespace Lakeview\Sdk;

use Composer\InstalledVersions;
use Lakeview\Sdk\Concerns\HasTraceId;
use Lakeview\Sdk\Concerns\PausesWithJitter;
use Lakeview\Sdk\Exceptions\ApiExceptionFactory;
use Override;
use Saloon\Contracts\Authenticator;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Auth\TokenAuthenticator;
use Saloon\Http\Connector;
use Saloon\Http\PendingRequest;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Plugins\HasTimeout;
use SensitiveParameter;
use Throwable;

final class LakeviewConnector extends Connector
{
    use HasTimeout;
    use HasTraceId;
    use PausesWithJitter;

    #[Override]
    public ?int $tries = 3;

    #[Override]
    public ?int $retryInterval = 250;

    #[Override]
    public ?bool $useExponentialBackoff = true;

    /**
     * An error response that won't be retried again comes back as a Response, not an exception.
     * Every resource calls `throw()` on it to raise the typed exception. A request that
     * got no response at all still throws Saloon's FatalRequestException.
     */
    #[Override]
    public ?bool $throwOnMaxTries = false;

    /**
     * Seconds to reach Lakeview. A caller often waits inside a web request,
     * so an unreachable Lakeview must fail fast, not hold the worker.
     */
    protected int $connectTimeout = 3;

    /**
     * Seconds for Lakeview to answer. A timed-out call is tried three times,
     * so the worst case stays under PHP's 30 second limit.
     */
    protected int $requestTimeout = 8;

    public function __construct(
        protected string $baseUrl,
        #[SensitiveParameter] protected ?string $token = null,
    ) {}

    public function boot(PendingRequest $pendingRequest): void
    {
        $this->addTraceIdHeader($pendingRequest);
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

        $shouldRetry = ApiExceptionFactory::retryable($response);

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
            'User-Agent' => 'lakeview-php-sdk/'.$this->version(),
        ];
    }

    /** The release Composer installed, so the number is written nowhere in this package. A git checkout reads as its branch, such as `dev-main`. */
    private function version(): string
    {
        if (! InstalledVersions::isInstalled('lakeview/laravel-sdk')) {
            return 'unknown';
        }

        return ltrim(InstalledVersions::getPrettyVersion('lakeview/laravel-sdk') ?? 'unknown', 'v');
    }
}
