<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use InvalidArgumentException;
use JsonException;
use Lakeview\Sdk\Data\CostEnvelopeData;
use Lakeview\Sdk\Data\WireAttributes;
use Lakeview\Sdk\Http\RetryDelay;
use Saloon\Http\Response;
use Throwable;
use TypeError;

/**
 * Turns any error body into a typed exception, even a malformed one. A bad body
 * never makes this class throw.
 *
 * An exception's `retryable` and `category` are the server's `meta.retryable` and
 * `meta.category`. A body without them (a proxy's error page, say) gets the class's own
 * category, and is retryable only on a 429 or a 5xx.
 */
final class ApiExceptionFactory
{
    /** @var array<string, class-string<LakeviewRequestException>> */
    private const array CODE_MAP = [
        'validation_failed' => ValidationFailedException::class,
        'unauthenticated' => UnauthenticatedException::class,
        'forbidden' => ForbiddenException::class,
        'missing_ability' => MissingAbilityException::class,
        'team_blocked' => TeamBlockedException::class,
        'resource_not_found' => ResourceNotFoundException::class,
        'method_not_allowed' => MethodNotAllowedException::class,
        'rate_limited' => RateLimitedException::class,
        'storage_quota_exceeded' => StorageQuotaExceededException::class,
        'feature_not_on_plan' => FeatureNotOnPlanException::class,
        'allowance_exceeded' => AllowanceExceededException::class,
        'overage_budget_exceeded' => OverageBudgetExceededException::class,
        'provider_budget_exhausted' => ProviderBudgetExhaustedException::class,
        'idempotency_key_reused' => IdempotencyKeyReusedException::class,
        'idempotency_conflict_in_flight' => IdempotencyConflictInFlightException::class,
        'live_capacity_unavailable' => LiveCapacityUnavailableException::class,
        'live_allowance_exhausted' => LiveAllowanceExhaustedException::class,
        'live_concurrency_limit_reached' => LiveConcurrencyLimitReachedException::class,
        'live_disabled' => LiveDisabledException::class,
        'live_bridge_dispatch_failed' => LiveBridgeDispatchFailedException::class,
        'live_stream_state_conflict' => LiveStreamStateConflictException::class,
        'service_unavailable' => ServiceUnavailableException::class,
        'server_error' => ServerErrorException::class,
        'conflict' => ConflictException::class,
        'request_rejected' => RequestRejectedException::class,
    ];

    public static function fromResponse(Response $response, ?Throwable $senderException = null): LakeviewRequestException
    {
        $error = new WireAttributes(self::firstError($response));
        $meta = $error->object('meta');

        $code = $error->stringOrNull('code');
        $class = $code !== null ? (self::CODE_MAP[$code] ?? UnknownApiException::class) : UnknownApiException::class;

        return new $class(
            response: $response,
            errorCode: $code ?? '',
            category: $meta->stringOrNull('category') ?? $class::CATEGORY,
            title: $error->stringOrNull('title'),
            detail: $error->stringOrNull('detail'),
            remediation: $meta->stringOrNull('remediation'),
            retryable: self::retryable($response),
            retryAfterSeconds: self::retryAfterFor($error, $response),
            docsUrl: $error->object('links')->stringOrNull('about'),
            previous: $senderException,
            cost: self::costFrom($response),
        );
    }

    /**
     * The body's `meta.retryable`. A body without it (a proxy's error page, say) counts
     * as retryable only on a 429 or a 5xx. The connector retries by this answer, and the
     * exception reports it, so the two always agree.
     */
    public static function retryable(Response $response): bool
    {
        $value = new WireAttributes(self::firstError($response))->object('meta')->raw('retryable');

        return is_bool($value) ? $value : ($response->status() === 429 || $response->status() >= 500);
    }

    /**
     * Reads `meta.retry_after_seconds` when the body has it, and the `Retry-After` header otherwise.
     */
    public static function retryAfterSeconds(Response $response): ?int
    {
        return self::retryAfterFor(new WireAttributes(self::firstError($response)), $response);
    }

    private static function retryAfterFor(WireAttributes $error, Response $response): ?int
    {
        $seconds = $error->object('meta')->raw('retry_after_seconds');

        if (! is_numeric($seconds)) {
            $seconds = $response->header('Retry-After');
        }

        return is_numeric($seconds) ? RetryDelay::seconds((float) $seconds) : null;
    }

    /**
     * The cost sits in the document's top-level `meta`, beside `errors`, not in the error's own meta.
     */
    private static function costFrom(Response $response): ?CostEnvelopeData
    {
        $meta = self::body($response)['meta'] ?? null;
        $cost = is_array($meta) ? ($meta['cost'] ?? null) : null;

        if (! is_array($cost)) {
            return null;
        }

        // A cost block the SDK can't read must not hide the denial it came with.
        try {
            return CostEnvelopeData::fromArray($cost);
        } catch (InvalidArgumentException|MissingWireFieldException|TypeError) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function firstError(Response $response): array
    {
        $errors = self::body($response)['errors'] ?? null;

        if (! is_array($errors) || ! isset($errors[0]) || ! is_array($errors[0])) {
            return [];
        }

        return $errors[0];
    }

    /**
     * Saloon's `json()` throws TypeError when the body decodes to a scalar or null,
     * because it caches the result in an `array` property. Such a body, like one that
     * is not JSON, reads as empty.
     *
     * @return array<mixed>
     */
    private static function body(Response $response): array
    {
        try {
            $body = $response->json();
        } catch (JsonException|TypeError) {
            return [];
        }

        return is_array($body) ? $body : [];
    }
}
