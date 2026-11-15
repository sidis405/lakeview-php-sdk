<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\SearchResultData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\Search\SearchRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

it('Lakeview::search()->query() projects an available-index search response into SearchResultData', function (): void {
    Saloon::fake([
        SearchRequest::class => MockResponse::make([
            'data' => [
                searchMoment('vid-1', 'hello world', 3.5),
                searchMoment('vid-2', 'hello again', 41.25),
            ],
            'count' => 2,
            'overage' => true,
            'index_status' => 'available',
            'request_id' => 'req-123',
        ], 200),
    ]);

    $result = Lakeview::search()->query('hello');

    expect($result)->toBeInstanceOf(SearchResultData::class)
        ->and($result->items)->toHaveCount(2)
        ->and($result->items[0])->toBe(searchMoment('vid-1', 'hello world', 3.5))
        ->and($result->count)->toBe(2)
        ->and($result->overage)->toBeTrue()
        ->and($result->indexStatus)->toBe('available')
        ->and($result->requestId)->toBe('req-123')
        ->and($result->isIndexAvailable())->toBeTrue();

    Saloon::assertSent(SearchRequest::class);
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

    $connector = fakeConnector();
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
            'overage' => false,
            'index_status' => 'available',
            'request_id' => 'req-1',
        ], 200),
    ]);

    $connector = fakeConnector();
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
