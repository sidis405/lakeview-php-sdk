<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use JsonException;
use Saloon\Http\Response;
use Throwable;
use TypeError;

/**
 * Turns any error body into a typed exception, even a malformed one. A bad body
 * never makes this class throw.
 *
 * An exception's `retryable` comes from CODE_MAP: is this kind of error worth
 * retrying at all? The connector asks a different question when it decides to
 * retry: retryable() reads the server's `meta.retryable` for this one response.
 * The two can differ, and that is on purpose.
 */
final class ApiExceptionFactory
{
    /**
     * A hostile server can send a Retry-After years in the future. Capping it keeps the
     * connector's retry, and any caller that sleeps on `retryAfterSeconds`, from hanging.
     */
    private const int MAX_RETRY_AFTER_SECONDS = 300;

    /**
     * The SDK decides `retryable` here, and a class's CATEGORY beats the body's, so a wrong
     * or missing value in the error body can't mislead a caller.
     *
     * @var array<string, array{class: class-string<LakeviewRequestException>, retryable: bool}>
     */
    private const array CODE_MAP = [
        'validation_failed' => ['class' => ValidationFailedException::class, 'retryable' => false],
        'unauthenticated' => ['class' => UnauthenticatedException::class, 'retryable' => false],
        'forbidden' => ['class' => ForbiddenException::class, 'retryable' => false],
        'missing_ability' => ['class' => MissingAbilityException::class, 'retryable' => false],
        'resource_not_found' => ['class' => ResourceNotFoundException::class, 'retryable' => false],
        'method_not_allowed' => ['class' => MethodNotAllowedException::class, 'retryable' => false],
        'rate_limited' => ['class' => RateLimitedException::class, 'retryable' => true],
        'storage_quota_exceeded' => ['class' => StorageQuotaExceededException::class, 'retryable' => false],
        'feature_not_on_plan' => ['class' => FeatureNotOnPlanException::class, 'retryable' => false],
        'spend_budget_exceeded' => ['class' => SpendBudgetExceededException::class, 'retryable' => false],
        'provider_budget_exhausted' => ['class' => ProviderBudgetExhaustedException::class, 'retryable' => true],
        'idempotency_key_reused' => ['class' => IdempotencyKeyReusedException::class, 'retryable' => false],
        'idempotency_conflict_in_flight' => ['class' => IdempotencyConflictInFlightException::class, 'retryable' => true],
        'live_capacity_unavailable' => ['class' => LiveCapacityUnavailableException::class, 'retryable' => true],
        'live_allowance_exhausted' => ['class' => LiveAllowanceExhaustedException::class, 'retryable' => false],
        'live_concurrency_limit_reached' => ['class' => LiveConcurrencyLimitReachedException::class, 'retryable' => false],
        'live_disabled' => ['class' => LiveDisabledException::class, 'retryable' => false],
        'live_bridge_dispatch_failed' => ['class' => LiveBridgeDispatchFailedException::class, 'retryable' => true],
        'live_stream_state_conflict' => ['class' => LiveStreamStateConflictException::class, 'retryable' => false],
        'server_error' => ['class' => ServerErrorException::class, 'retryable' => true],
    ];

    public static function fromResponse(Response $response, ?Throwable $senderException = null): LakeviewRequestException
    {
        $error = self::firstError($response);
        $meta = self::metaFrom($error);
        $links = isset($error['links']) && is_array($error['links']) ? $error['links'] : [];

        $code = self::stringOrNull($error['code'] ?? null);
        $mapping = $code !== null ? (self::CODE_MAP[$code] ?? null) : null;

        $class = $mapping['class'] ?? UnknownApiException::class;
        $retryable = $mapping['retryable'] ?? false;

        return new $class(
            $response,
            $code ?? '',
            $class::CATEGORY ?? self::stringOrNull($meta['category'] ?? null),
            self::stringOrNull($error['title'] ?? null),
            self::stringOrNull($error['detail'] ?? null),
            self::stringOrNull($meta['remediation'] ?? null),
            $retryable,
            self::retryAfterFor($error, $response),
            self::stringOrNull($links['about'] ?? null),
            $senderException,
        );
    }

    /**
     * Null when the body has no `meta.retryable`. The connector then retries only a 429 or a 5xx.
     */
    public static function retryable(Response $response): ?bool
    {
        $value = self::metaFrom(self::firstError($response))['retryable'] ?? null;

        return is_bool($value) ? $value : null;
    }

    /**
     * Reads `meta.retry_after_seconds` when the body has it, and the `Retry-After` header otherwise.
     */
    public static function retryAfterSeconds(Response $response): ?int
    {
        return self::retryAfterFor(self::firstError($response), $response);
    }

    /** @param  array<string, mixed>  $error */
    private static function retryAfterFor(array $error, Response $response): ?int
    {
        $meta = self::metaFrom($error);

        if (isset($meta['retry_after_seconds']) && is_numeric($meta['retry_after_seconds'])) {
            return self::clampRetryAfter(self::ceilToPositiveInt((float) $meta['retry_after_seconds']));
        }

        return self::clampRetryAfter(self::retryAfterFromHeader($response));
    }

    private static function clampRetryAfter(?int $seconds): ?int
    {
        if ($seconds === null) {
            return null;
        }

        return min($seconds, self::MAX_RETRY_AFTER_SECONDS);
    }

    /**
     * The header may be seconds or an HTTP-date. A past date means no wait.
     */
    private static function retryAfterFromHeader(Response $response): ?int
    {
        $header = $response->header('Retry-After');

        if (! is_string($header) || $header === '') {
            return null;
        }

        if (is_numeric($header)) {
            return self::ceilToPositiveInt((float) $header);
        }

        $timestamp = strtotime($header);

        if ($timestamp === false) {
            return null;
        }

        $delta = $timestamp - time();

        return $delta > 0 ? $delta : null;
    }

    /**
     * Rounds up, because the server's delay is the least it wants us to wait. Returns
     * null for zero or less, so it never turns into a sleep.
     */
    private static function ceilToPositiveInt(float $seconds): ?int
    {
        $ceiled = (int) ceil($seconds);

        return $ceiled > 0 ? $ceiled : null;
    }

    /**
     * Saloon's `json()` throws TypeError when the body decodes to a scalar or null,
     * because it caches the result in an `array` property. We catch that and treat
     * the body as carrying no error.
     *
     * @return array<string, mixed>
     */
    private static function firstError(Response $response): array
    {
        try {
            $body = $response->json();
        } catch (JsonException|TypeError) {
            return [];
        }

        if (! is_array($body)) {
            return [];
        }

        $errors = $body['errors'] ?? null;

        if (! is_array($errors) || ! isset($errors[0]) || ! is_array($errors[0])) {
            return [];
        }

        return $errors[0];
    }

    /**
     * @param  array<string, mixed>  $error
     * @return array<string, mixed>
     */
    private static function metaFrom(array $error): array
    {
        return isset($error['meta']) && is_array($error['meta']) ? $error['meta'] : [];
    }

    private static function stringOrNull(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }
}
