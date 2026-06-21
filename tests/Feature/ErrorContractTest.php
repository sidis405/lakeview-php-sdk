<?php

declare(strict_types=1);

use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Requests\GetCapabilitiesRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

it('returns the 422 response instead of throwing on a validation error', function (): void {
    Saloon::fake([
        GetCapabilitiesRequest::class => MockResponse::make([
            'errors' => [['status' => '422', 'title' => 'Unprocessable']],
        ], 422),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'token', retryInterval: 0);

    $response = $connector->send(new GetCapabilitiesRequest);

    expect($response->status())->toBe(422)
        ->and($response->json('errors.0.status'))->toBe('422');
});

it('returns the 401 response instead of throwing when unauthenticated', function (): void {
    Saloon::fake([
        GetCapabilitiesRequest::class => MockResponse::make([
            'errors' => [['status' => '401', 'title' => 'Unauthenticated']],
        ], 401),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', retryInterval: 0);

    $response = $connector->send(new GetCapabilitiesRequest);

    expect($response->status())->toBe(401);
});

it('returns the last 5xx response after retries are exhausted', function (): void {
    Saloon::fake([
        MockResponse::make(['errors' => [['status' => '503']]], 503),
        MockResponse::make(['errors' => [['status' => '503']]], 503),
        MockResponse::make(['errors' => [['status' => '503']]], 503),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'token', retryInterval: 0);

    $response = $connector->send(new GetCapabilitiesRequest);

    expect($response->status())->toBe(503);

    Saloon::assertSentCount(3);
});
