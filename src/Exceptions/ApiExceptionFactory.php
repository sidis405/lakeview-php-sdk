<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use JsonException;
use Saloon\Http\Response;
use Throwable;
use TypeError;

/**
 * Any body, even malformed or non-conforming, maps to a typed exception;
 * nothing here throws on a bad body.
 *
 * The exception's `retryable` is the code's intrinsic value from CODE_MAP. The
 * connector's retry decision uses the server's live `meta.retryable` via
 * retryable() instead. They answer different questions on purpose.
 */
final class ApiExceptionFactory
{
    /**
     * A hostile server can send a Retry-After years in the future. Clamping keeps a
     * consumer that sleeps on `retryAfterSeconds` from hanging. Matches the
     * connector's own 300s clamp.
     */
    private const int MAX_RETRY_AFTER_SECONDS = 300;

    /**
     * The SDK owns category and retryable so a caller is not misled by the envelope.
     *
     * @var array<string, array{class: class-string<LakeviewRequestException>, category: string, retryable: bool}>
     */
    private const array CODE_MAP = [
        'validation_failed' => ['class' => ValidationFailedException::class, 'category' => 'invalid_request', 'retryable' => false],
        'unauthenticated' => ['class' => UnauthenticatedException::class, 'category' => 'authentication', 'retryable' => false],
        'forbidden' => ['class' => ForbiddenException::class, 'category' => 'authorization', 'retryable' => false],
        'missing_ability' => ['class' => MissingAbilityException::class, 'category' => 'authorization', 'retryable' => false],
        'resource_not_found' => ['class' => ResourceNotFoundException::class, 'category' => 'invalid_request', 'retryable' => false],
        'method_not_allowed' => ['class' => MethodNotAllowedException::class, 'category' => 'invalid_request', 'retryable' => false],
        'rate_limited' => ['class' => RateLimitedException::class, 'category' => 'rate_limit', 'retryable' => true],
        'storage_quota_exceeded' => ['class' => StorageQuotaExceededException::class, 'category' => 'quota', 'retryable' => false],
        'feature_not_on_plan' => ['class' => FeatureNotOnPlanException::class, 'category' => 'quota', 'retryable' => false],
        'provider_budget_exhausted' => ['class' => ProviderBudgetExhaustedException::class, 'category' => 'provider', 'retryable' => true],
        'idempotency_key_reused' => ['class' => IdempotencyKeyReusedException::class, 'category' => 'invalid_request', 'retryable' => false],
        'idempotency_conflict_in_flight' => ['class' => IdempotencyConflictInFlightException::class, 'category' => 'invalid_request', 'retryable' => true],
        'live_capacity_unavailable' => ['class' => LiveCapacityUnavailableException::class, 'category' => 'provider', 'retryable' => true],
        'live_allowance_exhausted' => ['class' => LiveAllowanceExhaustedException::class, 'category' => 'quota', 'retryable' => false],
        'live_concurrency_limit_reached' => ['class' => LiveConcurrencyLimitReachedException::class, 'category' => 'quota', 'retryable' => false],
        'live_bridge_dispatch_failed' => ['class' => LiveBridgeDispatchFailedException::class, 'category' => 'provider', 'retryable' => true],
        'live_stream_state_conflict' => ['class' => LiveStreamStateConflictException::class, 'category' => 'invalid_request', 'retryable' => false],
        'server_error' => ['class' => ServerErrorException::class, 'category' => 'server', 'retryable' => true],
    ];

    public static function fromResponse(Response $response, ?Throwable $senderException = null): LakeviewRequestException
    {
        $error = self::firstError($response);
        $meta = self::metaFrom($error);
        $links = isset($error['links']) && is_array($error['links']) ? $error['links'] : [];

        $code = self::stringOrNull($error['code'] ?? null);
        $mapping = $code !== null ? (self::CODE_MAP[$code] ?? null) : null;

        $class = $mapping['class'] ?? UnknownApiException::class;
        $category = $mapping['category'] ?? self::stringOrNull($meta['category'] ?? null);
        $retryable = $mapping['retryable'] ?? false;

        return new $class(
            $response,
            $code ?? '',
            $category,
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
     * Null when the body carries no `meta.retryable`, so the connector can fall back
     * to its status heuristic.
     */
    public static function retryable(Response $response): ?bool
    {
        $value = self::metaFrom(self::firstError($response))['retryable'] ?? null;

        return is_bool($value) ? $value : null;
    }

    /**
     * `meta.retry_after_seconds` wins over the `Retry-After` header.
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
     * Rounds up because the server's delay is a minimum. Null for a non-positive
     * delay so it never becomes a sleep.
     */
    private static function ceilToPositiveInt(float $seconds): ?int
    {
        $ceiled = (int) ceil($seconds);

        return $ceiled > 0 ? $ceiled : null;
    }

    /**
     * A scalar or null JSON body throws TypeError because Saloon's decoded-body
     * cache is typed `array`.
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
