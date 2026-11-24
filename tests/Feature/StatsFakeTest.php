<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\DailyRowData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\Stats\ListDailyRowsRequest;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

it('Lakeview::stats()->daily() sends the filter it is given', function (array $arguments, array $expectedQuery): void {
    Saloon::fake([ListDailyRowsRequest::class => MockResponse::make(dailyPage([dailyRow()], null), 200)]);

    Lakeview::stats()->daily(...$arguments);

    Saloon::assertSent(function (ListDailyRowsRequest $request, Response $response) use ($expectedQuery): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::GET
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/stats/daily'
            && $sent->query()->all() === $expectedQuery;
    });
})->with([
    'a range of days' => [['from' => '2026-11-01', 'to' => '2026-11-20'], ['filter[from]' => '2026-11-01', 'filter[to]' => '2026-11-20']],
    'changed since' => [['changedSince' => '2026-11-20T00:00:00Z'], ['filter[changed_since]' => '2026-11-20T00:00:00Z']],
]);

it('Lakeview::stats()->daily() walks the cursor pages into one list', function (): void {
    Saloon::fake([
        ListDailyRowsRequest::class => fn (PendingRequest $request): MockResponse => $request->query()->get('cursor') === 'page-2'
            ? MockResponse::make(dailyPage([dailyRow('vid-2:2026-11-20', 'vid-2')], null), 200)
            : MockResponse::make(dailyPage([dailyRow()], 'page-2'), 200),
    ]);

    $rows = Lakeview::stats()->daily(changedSince: '2026-11-20T00:00:00Z');

    expect(array_map(fn (DailyRowData $row): string => $row->videoId, $rows))->toBe(['vid-1', 'vid-2']);
    Saloon::assertSent(fn (ListDailyRowsRequest $request, Response $response): bool => $response->getPendingRequest()->query()->all() === ['filter[changed_since]' => '2026-11-20T00:00:00Z', 'cursor' => 'page-2']);
});

it('fills a Daily Row from the recorded answer', function (): void {
    Saloon::fake([ListDailyRowsRequest::class => MockResponse::make(dailyPage([dailyRow()], null), 200)]);

    [$row] = Lakeview::stats()->daily(from: '2026-11-20', to: '2026-11-20');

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
