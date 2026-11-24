<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\DailyStatData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\Stats\ListDailyStatsRequest;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

/** A row as Lakeview's daily stats API answers it. */
function dailyRow(string $id = 'vid-1:2026-11-20', string $videoId = 'vid-1'): array
{
    return [
        'id' => $id,
        'type' => 'daily-rows',
        'attributes' => [
            'video_id' => $videoId,
            'date' => '2026-11-20',
            'plays' => 12,
            'loads' => 30,
            'viewers' => 9,
            'minutes_watched' => 41.5,
            'completion_rate' => 0.25,
            'average_percent_watched' => 0.6,
            'changed_at' => '2026-11-21T02:00:00.000000Z',
            'video_deleted' => false,
            'custom_fields' => ['partner' => 'Acme'],
        ],
    ];
}

/** @param  list<array<string, mixed>>  $rows */
function dailyPage(array $rows, ?string $nextCursor): array
{
    return [
        'data' => $rows,
        'links' => ['first' => null, 'last' => null, 'prev' => null, 'next' => $nextCursor === null ? null : "https://lakeview.test/api/v1/stats/daily?cursor={$nextCursor}"],
        'meta' => ['path' => 'https://lakeview.test/api/v1/stats/daily', 'per_page' => 100, 'next_cursor' => $nextCursor, 'prev_cursor' => null],
    ];
}

it('Lakeview::stats()->daily() sends the filter it is given', function (array $arguments, array $expectedQuery): void {
    Saloon::fake([ListDailyStatsRequest::class => MockResponse::make(dailyPage([dailyRow()], null), 200)]);

    Lakeview::stats()->daily(...$arguments);

    Saloon::assertSent(function (ListDailyStatsRequest $request, Response $response) use ($expectedQuery): bool {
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
        ListDailyStatsRequest::class => fn (PendingRequest $request): MockResponse => $request->query()->get('cursor') === 'page-2'
            ? MockResponse::make(dailyPage([dailyRow('vid-2:2026-11-20', 'vid-2')], null), 200)
            : MockResponse::make(dailyPage([dailyRow()], 'page-2'), 200),
    ]);

    $rows = Lakeview::stats()->daily(changedSince: '2026-11-20T00:00:00Z');

    expect(array_map(fn (DailyStatData $row): string => $row->videoId, $rows))->toBe(['vid-1', 'vid-2']);
    Saloon::assertSent(fn (ListDailyStatsRequest $request, Response $response): bool => $response->getPendingRequest()->query()->all() === ['filter[changed_since]' => '2026-11-20T00:00:00Z', 'cursor' => 'page-2']);
});

it('fills a daily stat from the recorded answer', function (): void {
    Saloon::fake([ListDailyStatsRequest::class => MockResponse::make(dailyPage([dailyRow()], null), 200)]);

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
