<?php

declare(strict_types=1);

use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Requests\GetCapabilitiesRequest;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

/**
 * tries=1 so the send returns the failed Response without throwing.
 */
function requestExceptionForStatus(int $status): RequestException
{
    Saloon::fake([
        GetCapabilitiesRequest::class => MockResponse::make(['errors' => []], $status),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'token', tries: 1);

    $exception = $connector->send(new GetCapabilitiesRequest)->toException();

    expect($exception)->toBeInstanceOf(RequestException::class);

    return $exception;
}

it('retries an overloaded API (429)', function (): void {
    $connector = new LakeviewConnector('https://example.test/api/v1', 'token');

    expect($connector->handleRetry(requestExceptionForStatus(429), new GetCapabilitiesRequest))->toBeTrue();
});

it('retries a server error (500)', function (): void {
    $connector = new LakeviewConnector('https://example.test/api/v1', 'token');

    expect($connector->handleRetry(requestExceptionForStatus(500), new GetCapabilitiesRequest))->toBeTrue();
});

it('does not retry a client error (404)', function (): void {
    $connector = new LakeviewConnector('https://example.test/api/v1', 'token');

    expect($connector->handleRetry(requestExceptionForStatus(404), new GetCapabilitiesRequest))->toBeFalse();
});

it('retries a transport fault (FatalRequestException)', function (): void {
    $connector = new LakeviewConnector('https://example.test/api/v1', 'token');

    $pendingRequest = $connector->createPendingRequest(new GetCapabilitiesRequest);
    $exception = new FatalRequestException(new Exception('connection reset'), $pendingRequest);

    expect($connector->handleRetry($exception, new GetCapabilitiesRequest))->toBeTrue();
});
