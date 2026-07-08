<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use JsonException;
use Saloon\Http\Response;
use Throwable;
use TypeError;

/**
 * Maps a failed `/api/v1` JSON:API error document onto the typed exception
 * hierarchy. It reads the first error object (`errors.0`), routes its `code`
 * through {@see self::CODE_MAP} to a distinct concrete exception, and hydrates the
 * agent-grade members from the envelope. A body with no recognizable `code`
 * yields {@see UnknownApiException} so the SDK never surfaces an untyped error.
 *
 * The "never an untyped error" guarantee holds for any body. A scalar, null, or
 * malformed JSON body, a missing or non-array `errors` list, or a non-array first
 * error all collapse to "no error object" and still produce an
 * {@see UnknownApiException}; nothing here throws on a non-conforming body.
 *
 * The `retryable` member carried on the exception is the error CODE's intrinsic
 * taxonomy value (see {@see self::CODE_MAP}), not whether the server happened to
 * emit `meta.retryable`. The connector's retry decision still consults the server's
 * live `meta.retryable` through {@see self::retryable()}; the two answer different
 * questions and are intentionally separate.
 */
final class ApiExceptionFactory
{
    /**
     * The longest retry delay the factory will report. A hostile or misconfigured
     * server can send `Retry-After: Sat, 01 Jan 3000 00:00:00 GMT` (or a numeric
     * `retry_after_seconds` in the billions); clamping here means a consumer that
     * reads and sleeps on the exception's `retryAfterSeconds` cannot be driven into
     * a multi-year hang. Mirrors the connector's own retry clamp, so the connector's
     * `min(..., 300)` at the sleep site is unchanged.
     */
    private const MAX_RETRY_AFTER_SECONDS = 300;

    /**
     * Each taxonomy `code` mapped to its concrete exception, its coarse `category`,
     * and its intrinsic `retryable` verdict, mirroring the public API error taxonomy
     * case for case. The category and retryable values are owned by the SDK so a
     * caller can trust them without re-reading (or being misled by) the envelope.
     *
     * @var array<string, array{class: class-string<LakeviewRequestException>, category: string, retryable: bool}>
     */
    private const CODE_MAP = [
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

    /**
     * Build the typed exception for a failed response. Always returns a
     * {@see LakeviewRequestException}; an unrecognized or missing `code` returns
     * an {@see UnknownApiException}. The transport (`sender`) exception, when one
     * occurred, is preserved as the cause chain.
     */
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
     * The server's live `meta.retryable` verdict, or `null` when the body carries
     * none so the connector can fall back to its status heuristic. This is the
     * server's per-instance signal, distinct from the code's intrinsic
     * {@see LakeviewRequestException::$retryable} taxonomy value.
     */
    public static function retryable(Response $response): ?bool
    {
        $value = self::metaFrom(self::firstError($response))['retryable'] ?? null;

        return is_bool($value) ? $value : null;
    }

    /**
     * The server-requested minimum wait before the next attempt: the
     * `meta.retry_after_seconds` field, or the `Retry-After` header when the meta
     * does not carry one. A fractional value rounds up to honor "at least". `null`
     * when neither source is present or the resolved delay is not positive.
     */
    public static function retryAfterSeconds(Response $response): ?int
    {
        return self::retryAfterFor(self::firstError($response), $response);
    }

    /**
     * Resolve the retry delay from an already-parsed first error plus the response
     * headers, so a single body parse serves both the exception member and the
     * connector's wait.
     *
     * @param  array<string, mixed>  $error
     */
    private static function retryAfterFor(array $error, Response $response): ?int
    {
        $meta = self::metaFrom($error);

        if (isset($meta['retry_after_seconds']) && is_numeric($meta['retry_after_seconds'])) {
            return self::clampRetryAfter(self::ceilToPositiveInt((float) $meta['retry_after_seconds']));
        }

        return self::clampRetryAfter(self::retryAfterFromHeader($response));
    }

    /**
     * Bound a parsed retry delay to {@see self::MAX_RETRY_AFTER_SECONDS}. `null`
     * passes through unchanged so "no delay" stays "no delay".
     */
    private static function clampRetryAfter(?int $seconds): ?int
    {
        if ($seconds === null) {
            return null;
        }

        return min($seconds, self::MAX_RETRY_AFTER_SECONDS);
    }

    /**
     * Parse the `Retry-After` header. It may be integer seconds or an HTTP-date; an
     * HTTP-date resolves to whole seconds from now, floored at zero (a past date
     * means no wait). `null` when the header is absent or unparseable.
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
     * Round a delay up to whole seconds, honoring "at least"; `null` when the
     * result is not positive so a zero or negative delay never becomes a sleep.
     */
    private static function ceilToPositiveInt(float $seconds): ?int
    {
        $ceiled = (int) ceil($seconds);

        return $ceiled > 0 ? $ceiled : null;
    }

    /**
     * The first error object, or an empty array when the body is missing, malformed,
     * scalar, null, or carries no `errors` list. Never throws on a non-conforming
     * body: a malformed JSON body is caught, and a non-array decoded body, a missing
     * or non-array `errors`, or a non-array first error all yield an empty array.
     *
     * A malformed body surfaces as a {@see JsonException}; a valid but non-array JSON
     * body (a bare scalar or `null`) surfaces as a {@see TypeError} because Saloon's
     * decoded-body cache is typed `array`. Both are caught here.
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
