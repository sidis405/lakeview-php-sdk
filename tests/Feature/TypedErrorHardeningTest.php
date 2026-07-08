<?php

declare(strict_types=1);

use Lakeview\Sdk\Exceptions\ApiExceptionFactory;
use Lakeview\Sdk\Exceptions\AuthenticationException;
use Lakeview\Sdk\Exceptions\AuthorizationException;
use Lakeview\Sdk\Exceptions\InvalidRequestException;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\ProviderException;
use Lakeview\Sdk\Exceptions\QuotaException;
use Lakeview\Sdk\Exceptions\RateLimitedException;
use Lakeview\Sdk\Exceptions\RateLimitException;
use Lakeview\Sdk\Exceptions\ServerErrorException;
use Lakeview\Sdk\Exceptions\ServerException;
use Lakeview\Sdk\Exceptions\UnknownApiException;
use Lakeview\Sdk\Exceptions\ValidationFailedException;
use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Requests\GetCapabilitiesRequest;
use Lakeview\Sdk\Tests\Support\RecordingSleeper;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

/**
 * The category bases keyed by the taxonomy `category` string the SDK encodes, used
 * to certify that every mapped leaf lives under the base its category names.
 *
 * @return array<string, class-string<LakeviewRequestException>>
 */
function categoryBaseClasses(): array
{
    return [
        'invalid_request' => InvalidRequestException::class,
        'authentication' => AuthenticationException::class,
        'authorization' => AuthorizationException::class,
        'quota' => QuotaException::class,
        'rate_limit' => RateLimitException::class,
        'provider' => ProviderException::class,
        'server' => ServerException::class,
    ];
}

/**
 * Send a single faked response with a raw (possibly non-JSON) string body and a
 * failing status, then map it to its typed exception without entering the retry loop.
 */
function exceptionForRawBody(string $body, int $status): LakeviewRequestException
{
    Saloon::fake([
        GetCapabilitiesRequest::class => MockResponse::make($body, $status),
    ]);

    return (new LakeviewConnector('https://example.test/api/v1', 'token', tries: 1))
        ->send(new GetCapabilitiesRequest)
        ->toException();
}

/**
 * Build the JSON:API error envelope for a code with an explicit `meta`, so a test can
 * make `meta.retryable` contradict the code's intrinsic taxonomy value.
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
 * Drive handleRetry once against a faked failing response and return the delays the
 * connector recorded through its sleeper, in order.
 *
 * @param  array<string, mixed>|string  $body
 * @param  array<string, string>  $headers
 * @return list<int>
 */
function recordedSleepsFor(array|string $body, int $status, array $headers = []): array
{
    Saloon::fake([
        GetCapabilitiesRequest::class => MockResponse::make($body, $status, $headers),
    ]);

    $exception = (new LakeviewConnector('https://example.test/api/v1', 'token', tries: 1))
        ->send(new GetCapabilitiesRequest)
        ->toException();

    $sleeper = new RecordingSleeper;
    $connector = new LakeviewConnector('https://example.test/api/v1', 'token', sleeper: $sleeper);

    $connector->handleRetry($exception, new GetCapabilitiesRequest);

    return $sleeper->sleeps;
}

it('keeps the code map, class hierarchy, and categories from drifting', function (): void {
    $reflection = new ReflectionClass(ApiExceptionFactory::class);

    /** @var array<string, array{class: class-string, category: string, retryable: bool}> $map */
    $map = $reflection->getConstant('CODE_MAP');

    expect($map)->toHaveCount(18);

    $bases = categoryBaseClasses();

    foreach ($map as $code => $entry) {
        expect(class_exists($entry['class']))->toBeTrue("class for {$code} exists");
        expect(is_subclass_of($entry['class'], LakeviewRequestException::class))
            ->toBeTrue("{$code} maps to a LakeviewRequestException");

        expect(array_key_exists($entry['category'], $bases))
            ->toBeTrue("category for {$code} is known");
        expect(is_subclass_of($entry['class'], $bases[$entry['category']]))
            ->toBeTrue("{$code} lives under the {$entry['category']} base");

        expect($entry['retryable'])->toBeBool();
    }
});

it('returns a typed UnknownApiException for any non-conforming body without throwing', function (string $body): void {
    $exception = null;

    expect(function () use ($body, &$exception): void {
        $exception = exceptionForRawBody($body, 500);
    })->not->toThrow(Throwable::class);

    expect($exception)->toBeInstanceOf(UnknownApiException::class)
        ->and($exception->errorCode)->toBe('')
        ->and($exception->retryable)->toBeFalse();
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

it('does not sleep on a negative retry_after_seconds', function (): void {
    $body = envelopeWithMeta('rate_limited', ['retryable' => true, 'retry_after_seconds' => -5]);

    expect(recordedSleepsFor($body, 429))->toBe([]);
});

it('rounds a fractional retry_after_seconds up to whole seconds', function (): void {
    $body = envelopeWithMeta('rate_limited', ['retryable' => true, 'retry_after_seconds' => 1.4]);

    expect(recordedSleepsFor($body, 429))->toBe([2000]);
});

it('clamps a retry_after_seconds above the cap to the maximum', function (): void {
    $body = envelopeWithMeta('rate_limited', ['retryable' => true, 'retry_after_seconds' => 1000]);

    expect(recordedSleepsFor($body, 429))->toBe([300000]);
});

it('parses an HTTP-date Retry-After header into a positive delay', function (): void {
    $header = gmdate('D, d M Y H:i:s', time() + 120).' GMT';

    $body = [
        'errors' => [[
            'status' => '503',
            'code' => 'server_error',
            'meta' => ['retryable' => true, 'category' => 'server'],
        ]],
    ];

    $sleeps = recordedSleepsFor($body, 503, ['Retry-After' => $header]);

    expect($sleeps)->toHaveCount(1)
        ->and($sleeps[0])->toBeGreaterThan(100_000)
        ->and($sleeps[0])->toBeLessThanOrEqual(121_000);
});

it('clamps a hostile numeric retry_after_seconds on the exception member so a caller cannot hang', function (): void {
    $body = envelopeWithMeta('rate_limited', ['retryable' => true, 'retry_after_seconds' => 9_000_000_000]);

    $exception = exceptionForRawBody((string) json_encode($body), 429);

    expect($exception->retryAfterSeconds)->toBe(300);
});

it('clamps a far-future HTTP-date Retry-After on the exception member', function (): void {
    // strtotime of a year-3000 date yields a delta of ~3e10 seconds; the member a
    // consumer might read and sleep on must be bounded, not just the connector's sleep.
    $header = 'Sat, 01 Jan 3000 00:00:00 GMT';

    $body = [
        'errors' => [[
            'status' => '503',
            'code' => 'server_error',
            'meta' => ['retryable' => true, 'category' => 'server'],
        ]],
    ];

    Saloon::fake([
        GetCapabilitiesRequest::class => MockResponse::make($body, 503, ['Retry-After' => $header]),
    ]);

    $exception = (new LakeviewConnector('https://example.test/api/v1', 'token', tries: 1))
        ->send(new GetCapabilitiesRequest)
        ->toException();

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
    'authentication' => ['unauthenticated', 'authentication', AuthenticationException::class],
    'authorization' => ['forbidden', 'authorization', AuthorizationException::class],
    'invalid_request' => ['validation_failed', 'invalid_request', InvalidRequestException::class],
    'quota' => ['storage_quota_exceeded', 'quota', QuotaException::class],
    'rate_limit' => ['rate_limited', 'rate_limit', RateLimitException::class],
    'provider' => ['provider_budget_exhausted', 'provider', ProviderException::class],
    'server' => ['server_error', 'server', ServerException::class],
]);

it('hydrates retryable from the code taxonomy, not the server meta flag', function (): void {
    $retryableCode = exceptionForRawBody(
        json_encode(envelopeWithMeta('rate_limited', ['retryable' => false])),
        429,
    );

    $nonRetryableCode = exceptionForRawBody(
        json_encode(envelopeWithMeta('validation_failed', ['retryable' => true])),
        422,
    );

    expect($retryableCode)->toBeInstanceOf(RateLimitedException::class)
        ->and($retryableCode->retryable)->toBeTrue()
        ->and($nonRetryableCode)->toBeInstanceOf(ValidationFailedException::class)
        ->and($nonRetryableCode->retryable)->toBeFalse();
});

it('preserves the transport sender exception as the cause chain', function (): void {
    Saloon::fake([
        GetCapabilitiesRequest::class => MockResponse::make(['errors' => [['code' => 'server_error']]], 500),
    ]);

    $response = (new LakeviewConnector('https://example.test/api/v1', 'token', tries: 1))
        ->send(new GetCapabilitiesRequest);

    $cause = new RuntimeException('connection reset');

    $exception = ApiExceptionFactory::fromResponse($response, $cause);

    expect($exception)->toBeInstanceOf(ServerErrorException::class)
        ->and($exception->getPrevious())->toBe($cause);
});
