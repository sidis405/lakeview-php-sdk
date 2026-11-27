<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\ViewerRowData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\Videos\GetVideoTotalsRequest;
use Lakeview\Sdk\Requests\Videos\ListVideoViewersRequest;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

it("reads a Video's Viewer Rows across cursor pages with the same filter", function (): void {
    Saloon::fake([
        MockResponse::make([
            'data' => [[
                'type' => 'viewer-rows',
                'id' => 'row-1',
                'attributes' => [
                    'viewer_ref' => 'member-1',
                    'live_seconds_watched' => 60,
                    'on_demand_seconds_watched' => 12,
                    'changed_at' => '2026-11-21T02:00:00Z',
                ],
            ]],
            'meta' => ['next_cursor' => 'page-2'],
        ]),
        MockResponse::make([
            'data' => [[
                'type' => 'viewer-rows',
                'id' => 'row-2',
                'attributes' => [
                    'viewer_ref' => 'member-2',
                    'live_seconds_watched' => 0,
                    'on_demand_seconds_watched' => 42,
                    'changed_at' => null,
                ],
            ]],
            'meta' => ['next_cursor' => null],
        ]),
    ]);

    $rows = Lakeview::videos()->viewers('vid-1', changedSince: '2026-11-20T00:00:00Z');

    expect(array_map(fn (ViewerRowData $row): array => $row->toArray(), $rows))->toBe([
        ['id' => 'row-1', 'viewerRef' => 'member-1', 'liveSecondsWatched' => 60, 'onDemandSecondsWatched' => 12, 'changedAt' => '2026-11-21T02:00:00Z'],
        ['id' => 'row-2', 'viewerRef' => 'member-2', 'liveSecondsWatched' => 0, 'onDemandSecondsWatched' => 42, 'changedAt' => null],
    ]);

    $filters = ['filter[changed_since]' => '2026-11-20T00:00:00Z'];

    foreach ([$filters, [...$filters, 'cursor' => 'page-2']] as $query) {
        Saloon::assertSent(function (ListVideoViewersRequest $request, Response $response) use ($query): bool {
            $sent = $response->getPendingRequest();

            return $sent->getMethod() === Method::GET
                && $sent->getUrl() === 'https://withlakeview.com/api/v1/videos/vid-1/viewers'
                && $sent->query()->all() === $query;
        });
    }
});

it('filters Viewer Rows by Viewer Ref when given', function (?string $viewerRef, array $query): void {
    Saloon::fake([ListVideoViewersRequest::class => MockResponse::make([
        'data' => [],
        'meta' => ['next_cursor' => null],
    ])]);

    expect(Lakeview::videos()->viewers('vid-1', viewerRef: $viewerRef))->toBe([]);

    Saloon::assertSent(fn (ListVideoViewersRequest $request, Response $response): bool => $response->getPendingRequest()->query()->all() === $query);
})->with([
    'one viewer' => ['member-1', ['filter[viewer_ref]' => 'member-1']],
    'all viewers' => [null, []],
]);

it('reads the live, on-demand and whole Video Totals from the response', function (): void {
    Saloon::fake([GetVideoTotalsRequest::class => MockResponse::make([
        'data' => [
            'id' => 'vid-1',
            'type' => 'video-totals',
            'attributes' => [
                'live' => ['viewers' => 4, 'plays' => 5, 'minutes_watched' => 20, 'completion_rate' => null, 'average_percent_watched' => null],
                'on_demand' => ['viewers' => 7, 'plays' => 9, 'minutes_watched' => 32.5, 'completion_rate' => 0.25, 'average_percent_watched' => 0.5],
                'whole' => ['viewers' => 9, 'plays' => 14, 'minutes_watched' => 52.5, 'completion_rate' => 0.25, 'average_percent_watched' => 0.5],
            ],
        ],
    ])]);

    expect(Lakeview::videos()->totals('vid-1')->toArray())->toBe([
        'id' => 'vid-1',
        'live' => ['viewers' => 4, 'plays' => 5, 'minutesWatched' => 20.0, 'completionRate' => null, 'averagePercentWatched' => null],
        'onDemand' => ['viewers' => 7, 'plays' => 9, 'minutesWatched' => 32.5, 'completionRate' => 0.25, 'averagePercentWatched' => 0.5],
        'whole' => ['viewers' => 9, 'plays' => 14, 'minutesWatched' => 52.5, 'completionRate' => 0.25, 'averagePercentWatched' => 0.5],
    ]);

    Saloon::assertSent(function (GetVideoTotalsRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::GET
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/videos/vid-1/totals'
            && $sent->query()->all() === [];
    });
});
