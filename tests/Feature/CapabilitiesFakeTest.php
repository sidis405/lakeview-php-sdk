<?php

declare(strict_types=1);

use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Requests\GetCapabilitiesRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

it('drives the capabilities request against a faked response', function (): void {
    Saloon::fake([
        GetCapabilitiesRequest::class => MockResponse::make([
            'data' => [
                [
                    'id' => 'show_video',
                    'type' => 'capabilities',
                    'attributes' => ['ability' => 'videos:read'],
                ],
            ],
        ], 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'fake-token');

    $response = $connector->send(new GetCapabilitiesRequest);

    expect($response->status())->toBe(200)
        ->and($response->json('data.0.id'))->toBe('show_video');

    Saloon::assertSent(GetCapabilitiesRequest::class);
});

it('sends the Bearer token and JSON:API accept header', function (): void {
    Saloon::fake([
        GetCapabilitiesRequest::class => MockResponse::make(['data' => []], 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'secret-token');

    $connector->send(new GetCapabilitiesRequest);

    Saloon::assertSent(function (GetCapabilitiesRequest $request, Response $response): bool {
        $headers = $response->getPendingRequest()->headers();

        return $headers->get('Authorization') === 'Bearer secret-token'
            && $headers->get('Accept') === 'application/vnd.api+json';
    });
});

it('sends no Authorization header when built without a token', function (): void {
    Saloon::fake([
        GetCapabilitiesRequest::class => MockResponse::make(['data' => []], 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1');

    $connector->send(new GetCapabilitiesRequest);

    Saloon::assertSent(function (GetCapabilitiesRequest $request, Response $response): bool {
        $headers = $response->getPendingRequest()->headers();

        return $headers->get('Authorization') === null
            && $headers->get('Accept') === 'application/vnd.api+json';
    });
});

it('resolves the capabilities endpoint under the versioned base URL', function (): void {
    $connector = new LakeviewConnector('https://example.test/api/v1');

    $pendingRequest = $connector->createPendingRequest(new GetCapabilitiesRequest);

    expect($pendingRequest->getUrl())->toBe('https://example.test/api/v1/capabilities');
});
