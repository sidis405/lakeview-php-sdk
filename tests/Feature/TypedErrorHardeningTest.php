<?php

declare(strict_types=1);

use Lakeview\Sdk\Exceptions\ApiExceptionFactory;
use Lakeview\Sdk\Exceptions\AuthorizationException;
use Lakeview\Sdk\Exceptions\InvalidRequestException;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\OverageBudgetExceededException;
use Lakeview\Sdk\Exceptions\ProviderException;
use Lakeview\Sdk\Exceptions\QuotaException;
use Lakeview\Sdk\Exceptions\RateLimitedException;
use Lakeview\Sdk\Exceptions\ServerErrorException;
use Lakeview\Sdk\Exceptions\UnknownApiException;
use Lakeview\Sdk\Exceptions\ValidationFailedException;
use Lakeview\Sdk\Requests\GetCapabilitiesRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

function exceptionForRawBody(string $body, int $status): LakeviewRequestException
{
    Saloon::fake([
        GetCapabilitiesRequest::class => MockResponse::make($body, $status),
    ]);

    return fakeConnector(tries: 1)
        ->send(new GetCapabilitiesRequest)
        ->toException();
}

/**
 * Takes the whole `meta`, so a test can send a body that leaves out what Lakeview
 * always sends, as a proxy's error page would.
 *
 * @param  array<string, mixed>  $meta
 * @return array<string, mixed>
 */
function envelopeWithMeta(string $code, array $meta): array
{
    return [
        'errors' => [[
            'status' => '400',
            'code' => $code,
            'title' => "Title for {$code}.",
            'meta' => $meta,
        ]],
    ];
}

/**
 * @param  array<string, mixed>|string  $body
 * @param  array<string, string>  $headers
 * @return list<int>
 */
function recordedSleepsFor(array|string $body, int $status, array $headers = []): array
{
    Saloon::fake([
        GetCapabilitiesRequest::class => MockResponse::make($body, $status, $headers),
    ]);

    $exception = fakeConnector(tries: 1)
        ->send(new GetCapabilitiesRequest)
        ->toException();

    fakeConnector()->handleRetry($exception, new GetCapabilitiesRequest);

    return test()->pauses();
}

it('returns a typed UnknownApiException for any non-conforming body without throwing', function (string $body): void {
    $exception = null;

    expect(function () use ($body, &$exception): void {
        $exception = exceptionForRawBody($body, 500);
    })->not->toThrow(Throwable::class);

    expect($exception)->toBeInstanceOf(UnknownApiException::class)
        ->and($exception->errorCode)->toBe('')
        ->and($exception->retryable)->toBeTrue();
})->with([
    'scalar int body' => '42',
    'scalar string body' => '"a string"',
    'null body' => 'null',
    'empty object body' => '{}',
    'empty errors list' => '{"errors":[]}',
    'malformed json' => 'not json{',
    'errors not an array' => '{"errors":"nope"}',
    'first error not an object' => '{"errors":["nope"]}',
]);

it('records no sleep when neither meta nor header carries a delay', function (): void {
    $body = [
        'errors' => [[
            'status' => '503',
            'code' => 'server_error',
            'meta' => ['retryable' => true, 'category' => 'server'],
        ]],
    ];

    expect(recordedSleepsFor($body, 503))->toBe([]);
});

it('rounds a fractional retry_after_seconds up to whole seconds', function (): void {
    $body = envelopeWithMeta('rate_limited', ['retryable' => true, 'retry_after_seconds' => 1.4]);

    expect(recordedSleepsFor($body, 429))->toBe([2000]);
});

it('clamps a retry_after_seconds above the cap to the maximum', function (): void {
    $body = envelopeWithMeta('rate_limited', ['retryable' => true, 'retry_after_seconds' => 1000]);

    expect(recordedSleepsFor($body, 429))->toBe([300000]);
});

it('clamps a hostile numeric retry_after_seconds on the exception member so a caller cannot hang', function (): void {
    $body = envelopeWithMeta('rate_limited', ['retryable' => true, 'retry_after_seconds' => 9_000_000_000]);

    $exception = exceptionForRawBody((string) json_encode($body), 429);

    expect($exception->retryAfterSeconds)->toBe(300);
});

it('lets a caller catch each whole category through its intermediate base', function (
    string $code,
    string $category,
    string $base,
): void {
    $exception = exceptionForRawBody(
        json_encode(['errors' => [['status' => '400', 'code' => $code, 'meta' => ['category' => $category]]]]),
        400,
    );

    expect($exception)->toBeInstanceOf($base);
})->with([
    'authorization' => ['forbidden', 'authorization', AuthorizationException::class],
    'invalid_request' => ['validation_failed', 'invalid_request', InvalidRequestException::class],
    'quota' => ['storage_quota_exceeded', 'quota', QuotaException::class],
    'provider' => ['provider_budget_exhausted', 'provider', ProviderException::class],
]);

it('reads retryable from the server meta flag, whatever the code', function (): void {
    $notRetryable = exceptionForRawBody(
        json_encode(envelopeWithMeta('rate_limited', ['retryable' => false])),
        429,
    );

    $retryable = exceptionForRawBody(
        json_encode(envelopeWithMeta('validation_failed', ['retryable' => true])),
        422,
    );

    expect($notRetryable)->toBeInstanceOf(RateLimitedException::class)
        ->and($notRetryable->retryable)->toBeFalse()
        ->and($retryable)->toBeInstanceOf(ValidationFailedException::class)
        ->and($retryable->retryable)->toBeTrue();
});

it('falls back to the class category, and to retrying only a 429 or a 5xx, when the body has no meta', function (string $code, int $status, bool $retryable): void {
    $exception = exceptionForRawBody(json_encode(envelopeWithMeta($code, [])), $status);

    expect($exception->retryable)->toBe($retryable)
        ->and($exception->category)->toBe($exception::CATEGORY);
})->with([
    'rate limited' => ['rate_limited', 429, true],
    'server error' => ['server_error', 503, true],
    'validation' => ['validation_failed', 422, false],
]);
it('still throws the typed denial when its cost block cannot be read', function (array $cost): void {
    $body = envelopeWithMeta('overage_budget_exceeded', ['retryable' => false, 'category' => 'quota']);
    $body['meta'] = ['cost' => $cost];

    $exception = exceptionForRawBody(json_encode($body), 402);

    expect($exception)->toBeInstanceOf(OverageBudgetExceededException::class)
        ->and($exception->cost)->toBeNull();
})->with([
    'no verdict' => [['meters' => []]],
    'a meter without its unit' => [['verdict' => 'denied', 'would_incur_overage' => true, 'would_cross_budget' => true, 'meters' => [['meter' => 'x', 'estimated_quantity' => 1]]]],
]);
it('preserves the transport sender exception as the cause chain', function (): void {
    Saloon::fake([
        GetCapabilitiesRequest::class => MockResponse::make(['errors' => [['code' => 'server_error']]], 500),
    ]);

    $response = fakeConnector(tries: 1)
        ->send(new GetCapabilitiesRequest);

    $cause = new RuntimeException('connection reset');

    $exception = ApiExceptionFactory::fromResponse($response, $cause);

    expect($exception)->toBeInstanceOf(ServerErrorException::class)
        ->and($exception->getPrevious())->toBe($cause);
});
