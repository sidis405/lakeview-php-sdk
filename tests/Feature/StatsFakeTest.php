<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\DailyRowData;
use Lakeview\Sdk\Data\LiveRowData;
use Lakeview\Sdk\Exceptions\ListPagingException;
use Lakeview\Sdk\Exceptions\MissingFieldException;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\Stats\ListDailyRowsRequest;
use Lakeview\Sdk\Requests\Stats\ListLiveRowsRequest;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

it('Lakeview::stats()->dailyRows() sends the filter it is given', function (array $arguments, array $expectedQuery): void {
    Saloon::fake([ListDailyRowsRequest::class => MockResponse::make(dailyPage([dailyRow()], null), 200)]);

    Lakeview::stats()->dailyRows(...$arguments);

    Saloon::assertSent(function (ListDailyRowsRequest $request, Response $response) use ($expectedQuery): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::GET
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/daily-rows'
            && $sent->query()->all() === $expectedQuery;
    });
})->with([
    'a range of days' => [['from' => '2026-11-01', 'to' => '2026-11-20'], ['filter[from]' => '2026-11-01', 'filter[to]' => '2026-11-20']],
    'changed since' => [['changedSince' => '2026-11-20T00:00:00Z'], ['filter[changed_since]' => '2026-11-20T00:00:00Z']],
]);

it('Lakeview::stats()->dailyRows() walks the cursor pages into one list', function (): void {
    Saloon::fake([
        ListDailyRowsRequest::class => fn (PendingRequest $request): MockResponse => $request->query()->get('cursor') === 'page-2'
            ? MockResponse::make(dailyPage([dailyRow('vid-2:2026-11-20', 'vid-2')], null), 200)
            : MockResponse::make(dailyPage([dailyRow()], 'page-2'), 200),
    ]);

    $rows = Lakeview::stats()->dailyRows(changedSince: '2026-11-20T00:00:00Z');

    expect(array_map(fn (DailyRowData $row): string => $row->videoId, $rows))->toBe(['vid-1', 'vid-2']);
    Saloon::assertSent(fn (ListDailyRowsRequest $request, Response $response): bool => $response->getPendingRequest()->query()->all() === ['filter[changed_since]' => '2026-11-20T00:00:00Z', 'cursor' => 'page-2']);
});

it('Lakeview::stats()->dailyRows() throws rather than stop at a page that does not say whether more follow', function (): void {
    $page = dailyPage([dailyRow(), dailyRow('vid-2:2026-11-20', 'vid-2')], 'page-2');
    unset($page['meta']['next_cursor']);
    Saloon::fake([ListDailyRowsRequest::class => MockResponse::make($page, 200)]);

    expect(fn (): array => Lakeview::stats()->dailyRows())
        ->toThrow(MissingFieldException::class, 'The response has no value for `next_cursor`, which the API always sends.');
});

it('Lakeview::stats()->dailyRows() throws rather than follow a cursor that would never end the walk', function (array $cursors, int $requests, string $message): void {
    Saloon::fake([
        ListDailyRowsRequest::class => fn (PendingRequest $request): MockResponse => MockResponse::make(
            dailyPage([dailyRow()], $cursors[$request->query()->get('cursor') ?? 'first']),
            200,
        ),
    ]);

    try {
        Lakeview::stats()->dailyRows();
        $this->fail('Expected ListPagingException.');
    } catch (ListPagingException $exception) {
        expect($exception->getMessage())->toStartWith($message)
            ->and($exception->retryable)->toBeFalse();
    }

    Saloon::assertSentCount($requests);
})->with([
    'an empty cursor' => [['first' => ''], 1, 'The server sent an empty `meta.next_cursor`, so the rest of the list cannot be read.'],
    'a cursor already followed' => [['first' => 'page-2', 'page-2' => 'page-3', 'page-3' => 'page-2'], 3, 'The server sent a `meta.next_cursor` it had already sent, so reading on would never end.'],
]);

it('fills a Daily Row from the recorded answer', function (): void {
    Saloon::fake([ListDailyRowsRequest::class => MockResponse::make(dailyPage([dailyRow()], null), 200)]);

    [$row] = Lakeview::stats()->dailyRows(from: '2026-11-20', to: '2026-11-20');

    expect($row->toArray())->toBe([
        'id' => 'vid-1:2026-11-20',
        'videoId' => 'vid-1',
        'date' => '2026-11-20',
        'plays' => 12,
        'loads' => 30,
        'viewers' => 9,
        'minutesWatched' => 41.5,
        'completionRate' => 0.25,
        'averagePercentWatched' => 0.6,
        'changedAt' => '2026-11-21T02:00:00.000000Z',
        'videoDeleted' => false,
        'customFields' => ['partner' => 'Acme'],
    ]);
});

it('Lakeview::stats()->liveRows() sends the filter it is given', function (array $arguments, array $expectedQuery): void {
    Saloon::fake([ListLiveRowsRequest::class => MockResponse::make(liveRowPage([liveRow()], null), 200)]);

    Lakeview::stats()->liveRows(...$arguments);

    Saloon::assertSent(function (ListLiveRowsRequest $request, Response $response) use ($expectedQuery): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::GET
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/live-rows'
            && $sent->query()->all() === $expectedQuery;
    });
})->with([
    'a range of days' => [['from' => '2026-11-01', 'to' => '2026-11-20'], ['filter[from]' => '2026-11-01', 'filter[to]' => '2026-11-20']],
    'changed since' => [['changedSince' => '2026-11-20T00:00:00Z'], ['filter[changed_since]' => '2026-11-20T00:00:00Z']],
    'one live stream' => [['liveStreamId' => 'live-1'], ['filter[live_stream_id]' => 'live-1']],
]);

it('Lakeview::stats()->liveRows() walks the cursor pages into one list', function (): void {
    Saloon::fake([
        ListLiveRowsRequest::class => fn (PendingRequest $request): MockResponse => $request->query()->get('cursor') === 'page-2'
            ? MockResponse::make(liveRowPage([liveRow('live-2:2026-11-20', 'live-2')], null), 200)
            : MockResponse::make(liveRowPage([liveRow()], 'page-2'), 200),
    ]);

    $rows = Lakeview::stats()->liveRows(changedSince: '2026-11-20T00:00:00Z');

    expect(array_map(fn (LiveRowData $row): string => $row->liveStreamId, $rows))->toBe(['live-1', 'live-2']);
    Saloon::assertSent(fn (ListLiveRowsRequest $request, Response $response): bool => $response->getPendingRequest()->query()->all() === ['filter[changed_since]' => '2026-11-20T00:00:00Z', 'cursor' => 'page-2']);
});

it('fills a Live Row from the recorded answer', function (): void {
    Saloon::fake([ListLiveRowsRequest::class => MockResponse::make(liveRowPage([liveRow()], null), 200)]);

    [$row] = Lakeview::stats()->liveRows(from: '2026-11-20', to: '2026-11-20');

    expect($row->toArray())->toBe([
        'id' => 'live-1:2026-11-20',
        'liveStreamId' => 'live-1',
        'recordingVideoId' => 'vid-1',
        'date' => '2026-11-20',
        'plays' => 40,
        'loads' => 55,
        'viewers' => 31,
        'minutesWatched' => 512.5,
        'completionRate' => 0.4,
        'averagePercentWatched' => 0.7,
        'changedAt' => '2026-11-21T02:00:00.000000Z',
    ]);
});

it('keeps the shares of a live that has not ended as null', function (): void {
    Saloon::fake([ListLiveRowsRequest::class => MockResponse::make(liveRowPage([liveRow(recordingVideoId: null, ended: false)], null), 200)]);

    [$row] = Lakeview::stats()->liveRows(liveStreamId: 'live-1');

    expect($row->recordingVideoId)->toBeNull()
        ->and($row->completionRate)->toBeNull()
        ->and($row->averagePercentWatched)->toBeNull();
});
