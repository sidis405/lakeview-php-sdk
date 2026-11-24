<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\RestreamDestinationData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\LiveStreams\AddRestreamDestinationRequest;
use Lakeview\Sdk\Requests\LiveStreams\ChangeRestreamDestinationRequest;
use Lakeview\Sdk\Requests\LiveStreams\GetLiveStreamRequest;
use Lakeview\Sdk\Requests\LiveStreams\ListRestreamDestinationsRequest;
use Lakeview\Sdk\Requests\LiveStreams\RemoveRestreamDestinationRequest;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

function expectRestreamDestination(RestreamDestinationData $destination, string $id = 'rd-1'): void
{
    expect($destination->toArray())->toBe([
        'id' => $id,
        'label' => 'LinkedIn company page',
        'platform' => 'linkedin',
        'url' => 'rtmps://live-api.linkedin.com/live',
        'keySet' => true,
        'state' => 'failing',
        'failureReason' => 'connection refused',
        'stateChangedAt' => '2026-11-21T10:00:00.000000Z',
    ]);
}

function sentRestreamRequest(string $class, Method $method, string $path, ?array $body = null): void
{
    Saloon::assertSent(function ($request, Response $response) use ($class, $method, $path, $body): bool {
        $sent = $response->getPendingRequest();

        return $request instanceof $class
            && $sent->getMethod() === $method
            && $sent->getUrl() === "https://withlakeview.com/api/v1/live-streams/ls-1/{$path}"
            && ($body === null || $sent->body()?->all() === $body);
    });
}

it('lists a live stream\'s restream destinations', function (): void {
    Saloon::fake([ListRestreamDestinationsRequest::class => MockResponse::make(['data' => [restreamResource('rd-1'), restreamResource('rd-2')]], 200)]);

    $destinations = Lakeview::liveStreams()->restreamDestinations('ls-1');

    expectRestreamDestination($destinations[0], 'rd-1');
    expectRestreamDestination($destinations[1], 'rd-2');
    sentRestreamRequest(ListRestreamDestinationsRequest::class, Method::GET, 'restream-destinations');
});

it('adds a restream destination with its stream key, and reads no key back', function (): void {
    Saloon::fake([AddRestreamDestinationRequest::class => MockResponse::make(['data' => restreamResource()], 201)]);
    $payload = ['label' => 'LinkedIn company page', 'platform' => 'linkedin', 'url' => 'rtmps://live-api.linkedin.com/live', 'stream_key' => 'abcd-efgh'];

    $destination = Lakeview::liveStreams()->addRestreamDestination('ls-1', $payload);

    expectRestreamDestination($destination);
    sentRestreamRequest(AddRestreamDestinationRequest::class, Method::POST, 'restream-destinations', $payload);
});

it('changes a restream destination\'s stream key', function (): void {
    Saloon::fake([ChangeRestreamDestinationRequest::class => MockResponse::make(['data' => restreamResource()], 200)]);

    $destination = Lakeview::liveStreams()->changeRestreamDestination('ls-1', 'rd-1', ['stream_key' => 'new-key']);

    expectRestreamDestination($destination);
    sentRestreamRequest(ChangeRestreamDestinationRequest::class, Method::PATCH, 'restream-destinations/rd-1', ['stream_key' => 'new-key']);
});

it('removes a restream destination', function (): void {
    Saloon::fake([RemoveRestreamDestinationRequest::class => MockResponse::make('', 204)]);

    Lakeview::liveStreams()->removeRestreamDestination('ls-1', 'rd-1');

    sentRestreamRequest(RemoveRestreamDestinationRequest::class, Method::DELETE, 'restream-destinations/rd-1');
});

it('lists a live stream\'s restream destinations on the live stream', function (): void {
    Saloon::fake([GetLiveStreamRequest::class => MockResponse::make(['data' => liveStreamResource([
        'restream_destinations' => [['id' => 'rd-1', ...restreamAttributes()], ['id' => 'rd-2', ...restreamAttributes()]],
    ], ['id' => 'ls-1'])], 200)]);

    $liveStream = Lakeview::liveStreams()->get('ls-1');

    expectRestreamDestination($liveStream->restreamDestinations[0], 'rd-1');
    expectRestreamDestination($liveStream->restreamDestinations[1], 'rd-2');
});
