<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\CapabilityData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Requests\GetCapabilitiesRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

it('Lakeview::capabilities()->list() reads each capability into a typed result', function (): void {
    $body = capabilitiesEnvelope();
    $body['data'][1] = $body['data'][0];
    $body['data'][1]['id'] = 'reprocess_video';
    $body['data'][1]['attributes'] = [
        'ability' => 'videos:write',
        'feature' => null,
        'cost_model' => ['meters' => [['meter' => 'processing_seconds', 'unit' => 'seconds']]],
        'operation' => ['method' => 'post', 'path' => '/v1/videos/{video}/reprocess'],
    ];
    expect($body)->toMatchResponseSchema('get', '/v1/capabilities', 200);
    Saloon::fake([GetCapabilitiesRequest::class => MockResponse::make($body, 200)]);

    $capabilities = Lakeview::capabilities()->list();

    expect(array_map(fn (CapabilityData $capability): string => $capability->id, $capabilities))->toBe(['show_video', 'reprocess_video'])
        ->and($capabilities[1]->toArray())->toBe([
            'id' => 'reprocess_video',
            'ability' => 'videos:write',
            'feature' => null,
            'costModelMeters' => ['processing_seconds' => 'seconds'],
            'operationMethod' => 'post',
            'operationPath' => '/v1/videos/{video}/reprocess',
        ]);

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

it('Lakeview::capabilities()->list() reads an action that needs the screenings feature', function (): void {
    $body = capabilitiesEnvelope();
    $body['data'][0]['id'] = 'create_screening';
    $body['data'][0]['attributes'] = [
        'ability' => 'videos:write',
        'feature' => 'screenings',
        'cost_model' => ['meters' => []],
        'operation' => ['method' => 'post', 'path' => '/v1/screenings'],
    ];
    expect($body)->toMatchResponseSchema('get', '/v1/capabilities', 200);
    Saloon::fake([GetCapabilitiesRequest::class => MockResponse::make($body, 200)]);

    expect(Lakeview::capabilities()->list()[0]->feature)->toBe('screenings');
});
