<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\CostEnvelopeData;
use Lakeview\Sdk\Exceptions\ConflictException;
use Lakeview\Sdk\Exceptions\FeatureNotOnPlanException;
use Lakeview\Sdk\Exceptions\ForbiddenException;
use Lakeview\Sdk\Exceptions\IdempotencyConflictInFlightException;
use Lakeview\Sdk\Exceptions\IdempotencyKeyReusedException;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\LiveAllowanceExhaustedException;
use Lakeview\Sdk\Exceptions\LiveBridgeDispatchFailedException;
use Lakeview\Sdk\Exceptions\LiveCapacityUnavailableException;
use Lakeview\Sdk\Exceptions\LiveConcurrencyLimitReachedException;
use Lakeview\Sdk\Exceptions\LiveDisabledException;
use Lakeview\Sdk\Exceptions\LiveStreamStateConflictException;
use Lakeview\Sdk\Exceptions\MethodNotAllowedException;
use Lakeview\Sdk\Exceptions\MissingAbilityException;
use Lakeview\Sdk\Exceptions\OverageBudgetExceededException;
use Lakeview\Sdk\Exceptions\ProviderBudgetExhaustedException;
use Lakeview\Sdk\Exceptions\RateLimitedException;
use Lakeview\Sdk\Exceptions\RequestRejectedException;
use Lakeview\Sdk\Exceptions\ResourceNotFoundException;
use Lakeview\Sdk\Exceptions\ServerErrorException;
use Lakeview\Sdk\Exceptions\ServiceUnavailableException;
use Lakeview\Sdk\Exceptions\StorageQuotaExceededException;
use Lakeview\Sdk\Exceptions\TeamBlockedException;
use Lakeview\Sdk\Exceptions\UnauthenticatedException;
use Lakeview\Sdk\Exceptions\UnknownApiException;
use Lakeview\Sdk\Exceptions\ValidationFailedException;
use Lakeview\Sdk\Requests\GetCapabilitiesRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

/**
 * Sets `meta.category` to a value no SDK class has, so a test can show that the
 * exception carries the server's category, not its class's own.
 *
 * @return array<string, mixed>
 */
function envelopeFor(string $code, int $status, bool $retryable, ?int $retryAfter = null): array
{
    $meta = [
        'retryable' => $retryable,
        'remediation' => "Recover from {$code}.",
        'category' => 'claimed_by_server',
    ];

    if ($retryAfter !== null) {
        $meta['retry_after_seconds'] = $retryAfter;
    }

    return [
        'errors' => [[
            'status' => (string) $status,
            'code' => $code,
            'title' => "Title for {$code}.",
            'detail' => "Detail for {$code}.",
            'meta' => $meta,
            'links' => ['about' => "https://withlakeview.com/docs#error-{$code}"],
        ]],
    ];
}

/**
 * With tries=1 the request is sent once and never retried, so the error response comes straight back.
 */
function exceptionForEnvelope(array $body, int $status): LakeviewRequestException
{
    Saloon::fake([
        GetCapabilitiesRequest::class => MockResponse::make($body, $status),
    ]);

    $connector = fakeConnector(tries: 1);

    return $connector->send(new GetCapabilitiesRequest)->toException();
}

it('maps each taxonomy code to its distinct typed exception and hydrates the agent-grade members', function (
    string $code,
    string $expectedClass,
    int $status,
    bool $retryable,
    ?int $retryAfter,
): void {
    $exception = exceptionForEnvelope(envelopeFor($code, $status, $retryable, $retryAfter), $status);

    expect($exception)->toBeInstanceOf($expectedClass)
        ->and($exception)->toBeInstanceOf(LakeviewRequestException::class)
        ->and($exception->errorCode)->toBe($code)
        ->and($exception->category)->toBe('claimed_by_server')
        ->and($exception->title)->toBe("Title for {$code}.")
        ->and($exception->detail)->toBe("Detail for {$code}.")
        ->and($exception->remediation)->toBe("Recover from {$code}.")
        ->and($exception->retryable)->toBe($retryable)
        ->and($exception->retryAfterSeconds)->toBe($retryAfter)
        ->and($exception->docsUrl)->toBe("https://withlakeview.com/docs#error-{$code}")
        ->and($exception->cost)->toBeNull()
        ->and($exception->getResponse()->status())->toBe($status);
})->with([
    'validation_failed' => ['validation_failed', ValidationFailedException::class, 422, false, null],
    'unauthenticated' => ['unauthenticated', UnauthenticatedException::class, 401, false, null],
    'forbidden' => ['forbidden', ForbiddenException::class, 403, false, null],
    'missing_ability' => ['missing_ability', MissingAbilityException::class, 403, false, null],
    'team_blocked' => ['team_blocked', TeamBlockedException::class, 403, false, null],
    'resource_not_found' => ['resource_not_found', ResourceNotFoundException::class, 404, false, null],
    'method_not_allowed' => ['method_not_allowed', MethodNotAllowedException::class, 405, false, null],
    'rate_limited' => ['rate_limited', RateLimitedException::class, 429, true, 30],
    'storage_quota_exceeded' => ['storage_quota_exceeded', StorageQuotaExceededException::class, 402, false, null],
    'feature_not_on_plan' => ['feature_not_on_plan', FeatureNotOnPlanException::class, 402, false, null],
    'overage_budget_exceeded' => ['overage_budget_exceeded', OverageBudgetExceededException::class, 402, false, null],
    'provider_budget_exhausted' => ['provider_budget_exhausted', ProviderBudgetExhaustedException::class, 503, true, 60],
    'idempotency_key_reused' => ['idempotency_key_reused', IdempotencyKeyReusedException::class, 422, false, null],
    'idempotency_conflict_in_flight' => ['idempotency_conflict_in_flight', IdempotencyConflictInFlightException::class, 409, true, 2],
    'live_capacity_unavailable' => ['live_capacity_unavailable', LiveCapacityUnavailableException::class, 503, true, 15],
    'live_allowance_exhausted' => ['live_allowance_exhausted', LiveAllowanceExhaustedException::class, 402, false, null],
    'live_concurrency_limit_reached' => ['live_concurrency_limit_reached', LiveConcurrencyLimitReachedException::class, 409, false, null],
    'live_disabled' => ['live_disabled', LiveDisabledException::class, 503, false, null],
    'live_bridge_dispatch_failed' => ['live_bridge_dispatch_failed', LiveBridgeDispatchFailedException::class, 502, true, 15],
    'live_stream_state_conflict' => ['live_stream_state_conflict', LiveStreamStateConflictException::class, 409, false, null],
    'service_unavailable' => ['service_unavailable', ServiceUnavailableException::class, 503, true, 30],
    'server_error' => ['server_error', ServerErrorException::class, 500, true, 5],
    'conflict' => ['conflict', ConflictException::class, 409, false, null],
    'request_rejected' => ['request_rejected', RequestRejectedException::class, 415, false, null],
]);

it('exposes the cost estimate from the document meta on a denial', function (string $code, string $expectedClass, int $status): void {
    $body = envelopeFor($code, $status, false);
    $body['meta'] = ['cost' => [
        'meters' => [['meter' => 'translation.characters', 'estimated_quantity' => 1200, 'unit' => 'character']],
        'would_incur_overage' => true,
        'would_cross_budget' => true,
        'verdict' => 'denied',
        'reason' => $code,
        'estimated_cost' => 340,
    ]];

    $exception = exceptionForEnvelope($body, $status);

    expect($exception)->toBeInstanceOf($expectedClass)
        ->and($exception->cost)->toBeInstanceOf(CostEnvelopeData::class)
        ->and($exception->cost?->verdict)->toBe('denied')
        ->and($exception->cost?->reason)->toBe($code)
        ->and($exception->cost?->wouldCrossBudget)->toBeTrue()
        ->and($exception->cost?->estimatedCost)->toBe(340)
        ->and($exception->cost?->meters[0]->meter)->toBe('translation.characters')
        ->and($exception->cost?->meters[0]->estimatedQuantity)->toBe(1200);
})->with([
    'overage_budget_exceeded' => ['overage_budget_exceeded', OverageBudgetExceededException::class, 402],
    'feature_not_on_plan' => ['feature_not_on_plan', FeatureNotOnPlanException::class, 402],
    'provider_budget_exhausted' => ['provider_budget_exhausted', ProviderBudgetExhaustedException::class, 503],
]);

it('falls back to a typed UnknownApiException for an unrecognized code', function (): void {
    $exception = exceptionForEnvelope([
        'errors' => [['status' => '418', 'code' => 'teapot', 'title' => 'I am a teapot.']],
    ], 418);

    expect($exception)->toBeInstanceOf(UnknownApiException::class)
        ->and($exception)->toBeInstanceOf(LakeviewRequestException::class)
        ->and($exception->errorCode)->toBe('teapot')
        ->and($exception->retryable)->toBeFalse();
});

it('falls back to a typed UnknownApiException when the body carries no error code', function (): void {
    $exception = exceptionForEnvelope(['errors' => [['status' => '500']]], 500);

    expect($exception)->toBeInstanceOf(UnknownApiException::class)
        ->and($exception->errorCode)->toBe('');
});

it('raises the typed exception immediately for a non-retryable code without retrying', function (): void {
    Saloon::fake([
        GetCapabilitiesRequest::class => MockResponse::make(
            envelopeFor('validation_failed', 422, false),
            422,
        ),
    ]);

    $connector = fakeConnector(retryInterval: 0);

    $response = $connector->send(new GetCapabilitiesRequest);

    expect($response->status())->toBe(422)
        ->and($response->toException())->toBeInstanceOf(ValidationFailedException::class);

    Saloon::assertSentCount(1);
});

it('retries a retryable code up to tries, honoring the server delay between attempts', function (): void {
    $body = envelopeFor('rate_limited', 429, true, retryAfter: 2);

    Saloon::fake([
        MockResponse::make($body, 429),
        MockResponse::make($body, 429),
        MockResponse::make($body, 429),
    ]);

    $connector = fakeConnector(retryInterval: 0);

    $response = $connector->send(new GetCapabilitiesRequest);

    expect($response->status())->toBe(429);

    // Three attempts means two waits between them, each at least the 2s minimum.
    Saloon::assertSentCount(3);
    expect($this->pauses())->toBe([2000, 2000]);
});

it('honors meta.retry_after_seconds as the minimum backoff', function (): void {
    Saloon::fake([
        GetCapabilitiesRequest::class => MockResponse::make(
            envelopeFor('rate_limited', 429, true, retryAfter: 30),
            429,
        ),
    ]);

    $exception = fakeConnector(tries: 1)
        ->send(new GetCapabilitiesRequest)
        ->toException();

    expect(fakeConnector()->handleRetry($exception, new GetCapabilitiesRequest))->toBeTrue()
        ->and($this->pauses())->toBe([30000]);
});

it('honors the Retry-After header when the meta carries no delay', function (): void {
    Saloon::fake([
        GetCapabilitiesRequest::class => MockResponse::make(
            ['errors' => [[
                'status' => '503',
                'code' => 'server_error',
                'title' => 'An unexpected error occurred.',
                'meta' => ['retryable' => true, 'remediation' => 'Retry.', 'category' => 'server'],
            ]]],
            503,
            ['Retry-After' => '45'],
        ),
    ]);

    $exception = fakeConnector(tries: 1)
        ->send(new GetCapabilitiesRequest)
        ->toException();

    expect(fakeConnector()->handleRetry($exception, new GetCapabilitiesRequest))->toBeTrue()
        ->and($this->pauses())->toBe([45000]);
});

it('respects an explicit meta.retryable false even when the status looks retryable', function (): void {
    Saloon::fake([
        GetCapabilitiesRequest::class => MockResponse::make(
            ['errors' => [[
                'status' => '503',
                'code' => 'server_error',
                'title' => 'An unexpected error occurred.',
                'meta' => ['retryable' => false, 'remediation' => 'Stop.', 'category' => 'server'],
            ]]],
            503,
        ),
    ]);

    $exception = fakeConnector(tries: 1)
        ->send(new GetCapabilitiesRequest)
        ->toException();

    $connector = fakeConnector();

    expect($connector->handleRetry($exception, new GetCapabilitiesRequest))->toBeFalse();
});
