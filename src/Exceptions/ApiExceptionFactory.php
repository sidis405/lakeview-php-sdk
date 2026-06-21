<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use JsonException;
use Saloon\Http\Response;

/**
 * Maps a failed `/api/v1` JSON:API error document onto the typed exception
 * hierarchy. It reads the first error object (`errors.0`), routes its `code`
 * through {@see self::CODE_MAP} to a distinct concrete exception, and hydrates the
 * agent-grade members from the envelope. A body with no recognizable `code`
 * yields {@see UnknownApiException} so the SDK never surfaces an untyped error.
 *
 * The retry helpers ({@see self::retryable()}, {@see self::retryAfterSeconds()})
 * read the same envelope so the connector's retry posture and the thrown exception
 * agree on a single parse of the contract.
 */
final class ApiExceptionFactory
{
    /**
     * Each taxonomy `code` mapped to its distinct concrete exception, mirroring
     * the public API error taxonomy case for case.
     *
     * @var array<string, class-string<LakeviewRequestException>>
     */
    private const CODE_MAP = [
        'validation_failed' => ValidationFailedException::class,
        'unauthenticated' => UnauthenticatedException::class,
        'forbidden' => ForbiddenException::class,
        'missing_ability' => MissingAbilityException::class,
        'resource_not_found' => ResourceNotFoundException::class,
        'method_not_allowed' => MethodNotAllowedException::class,
        'rate_limited' => RateLimitedException::class,
        'storage_quota_exceeded' => StorageQuotaExceededException::class,
        'feature_not_on_plan' => FeatureNotOnPlanException::class,
        'provider_budget_exhausted' => ProviderBudgetExhaustedException::class,
        'idempotency_key_reused' => IdempotencyKeyReusedException::class,
        'idempotency_conflict_in_flight' => IdempotencyConflictInFlightException::class,
        'live_capacity_unavailable' => LiveCapacityUnavailableException::class,
        'live_allowance_exhausted' => LiveAllowanceExhaustedException::class,
        'live_concurrency_limit_reached' => LiveConcurrencyLimitReachedException::class,
        'live_bridge_dispatch_failed' => LiveBridgeDispatchFailedException::class,
        'live_stream_state_conflict' => LiveStreamStateConflictException::class,
        'server_error' => ServerErrorException::class,
    ];

    /**
     * Build the typed exception for a failed response. Always returns a
     * {@see LakeviewRequestException}; an unrecognized or missing `code` returns
     * an {@see UnknownApiException}.
     */
    public static function fromResponse(Response $response): LakeviewRequestException
    {
        $error = self::firstError($response);
        $meta = self::metaFrom($error);
        $links = isset($error['links']) && is_array($error['links']) ? $error['links'] : [];

        $code = self::stringOrNull($error['code'] ?? null);
        $class = $code !== null ? (self::CODE_MAP[$code] ?? UnknownApiException::class) : UnknownApiException::class;

        return new $class(
            $response,
            $code ?? '',
            self::stringOrNull($meta['category'] ?? null),
            self::stringOrNull($error['title'] ?? null),
            self::stringOrNull($error['detail'] ?? null),
            self::stringOrNull($meta['remediation'] ?? null),
            isset($meta['retryable']) && is_bool($meta['retryable']) ? $meta['retryable'] : false,
            self::retryAfterSeconds($response),
            self::stringOrNull($links['about'] ?? null),
        );
    }

    /**
     * The server's `meta.retryable` verdict, or `null` when the body carries none
     * so the connector can fall back to its status heuristic.
     */
    public static function retryable(Response $response): ?bool
    {
        $value = self::metaFrom(self::firstError($response))['retryable'] ?? null;

        return is_bool($value) ? $value : null;
    }

    /**
     * The server-requested minimum wait before the next attempt: the
     * `meta.retry_after_seconds` field, or the `Retry-After` header when the meta
     * does not carry one. `null` when neither is present.
     */
    public static function retryAfterSeconds(Response $response): ?int
    {
        $meta = self::metaFrom(self::firstError($response));

        if (isset($meta['retry_after_seconds']) && is_numeric($meta['retry_after_seconds'])) {
            return (int) $meta['retry_after_seconds'];
        }

        $header = $response->header('Retry-After');

        return is_string($header) && is_numeric($header) ? (int) $header : null;
    }

    /**
     * The first error object, or an empty array when the body is missing, malformed,
     * or carries no `errors` list.
     *
     * @return array<string, mixed>
     */
    private static function firstError(Response $response): array
    {
        try {
            $errors = $response->json('errors');
        } catch (JsonException) {
            return [];
        }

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
