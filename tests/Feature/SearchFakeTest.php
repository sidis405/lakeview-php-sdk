<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\SearchResultData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Requests\Search\SearchRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

it('projects an available-index search response into SearchResultData', function (): void {
    Saloon::fake([
        SearchRequest::class => MockResponse::make([
            'data' => [
                ['video_id' => 'vid-1', 'snippet' => 'hello world'],
                ['video_id' => 'vid-2', 'snippet' => 'hello again'],
            ],
            'count' => 2,
            'overage' => 'none',
            'index_status' => 'available',
            'request_id' => 'req-123',
        ], 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $result = $connector->send(new SearchRequest('hello'))->dto();

    expect($result)->toBeInstanceOf(SearchResultData::class)
        ->and($result->items)->toHaveCount(2)
        ->and($result->items[0])->toBe(['video_id' => 'vid-1', 'snippet' => 'hello world'])
        ->and($result->count)->toBe(2)
        ->and($result->overage)->toBe('none')
        ->and($result->indexStatus)->toBe('available')
        ->and($result->requestId)->toBe('req-123')
        ->and($result->isIndexAvailable())->toBeTrue();
});

it('projects an unavailable-index search response into SearchResultData', function (): void {
    Saloon::fake([
        SearchRequest::class => MockResponse::make([
            'data' => [],
            'count' => 0,
            'index_status' => 'unavailable',
            'request_id' => 'req-456',
        ], 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $result = $connector->send(new SearchRequest('hello'))->dto();

    expect($result->items)->toBe([])
        ->and($result->count)->toBe(0)
        ->and($result->indexStatus)->toBe('unavailable')
        ->and($result->requestId)->toBe('req-456')
        ->and($result->overage)->toBeNull()
        ->and($result->isIndexAvailable())->toBeFalse();
});

it('sends the required q term and merges optional filters as query params', function (): void {
    $mock = Saloon::fake([
        SearchRequest::class => MockResponse::make([
            'data' => [],
            'count' => 0,
            'overage' => 'none',
            'index_status' => 'available',
            'request_id' => 'req-1',
        ], 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $connector->send(new SearchRequest('keynote', [
        'video_id' => 'vid-1',
        'language' => 'en',
    ]));

    expect($mock->getLastPendingRequest()->query()->all())->toBe([
        'q' => 'keynote',
        'video_id' => 'vid-1',
        'language' => 'en',
    ]);
});

it('resolves the search endpoint relative to the versioned base URL', function (): void {
    $connector = new LakeviewConnector('https://example.test/api/v1');
    $pending = $connector->createPendingRequest(new SearchRequest('hello'));

    expect($pending->getUrl())->toBe('https://example.test/api/v1/search');
});

it('Lakeview::search()->query() sends SearchRequest and returns SearchResultData', function (): void {
    Saloon::fake([
        SearchRequest::class => MockResponse::make([
            'data' => [['video_id' => 'vid-1']],
            'count' => 1,
            'overage' => 'none',
            'index_status' => 'available',
            'request_id' => 'req-1',
        ], 200),
    ]);

    $result = Lakeview::search()->query('hello', ['language' => 'en']);

    expect($result)->toBeInstanceOf(SearchResultData::class)->and($result->count)->toBe(1);

    Saloon::assertSent(SearchRequest::class);
});
