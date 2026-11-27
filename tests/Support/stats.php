<?php

declare(strict_types=1);

/** A Daily Row as `/v1/daily-rows` answers it. */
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
        'links' => ['first' => null, 'last' => null, 'prev' => null, 'next' => $nextCursor === null ? null : "https://lakeview.test/api/v1/daily-rows?cursor={$nextCursor}"],
        'meta' => ['path' => 'https://lakeview.test/api/v1/daily-rows', 'per_page' => 100, 'next_cursor' => $nextCursor, 'prev_cursor' => null],
    ];
}

/** A Live Row as `/v1/live-rows` answers it. A live that has not ended has null shares. */
function liveRow(string $id = 'live-1:2026-11-20', string $liveStreamId = 'live-1', ?string $recordingVideoId = 'vid-1', bool $ended = true): array
{
    return [
        'id' => $id,
        'type' => 'live-rows',
        'attributes' => [
            'live_stream_id' => $liveStreamId,
            'recording_video_id' => $recordingVideoId,
            'date' => '2026-11-20',
            'plays' => 40,
            'loads' => 55,
            'viewers' => 31,
            'minutes_watched' => 512.5,
            'completion_rate' => $ended ? 0.4 : null,
            'average_percent_watched' => $ended ? 0.7 : null,
            'changed_at' => '2026-11-21T02:00:00.000000Z',
        ],
    ];
}

/** @param  list<array<string, mixed>>  $rows */
function liveRowPage(array $rows, ?string $nextCursor): array
{
    return [
        'data' => $rows,
        'links' => ['first' => null, 'last' => null, 'prev' => null, 'next' => $nextCursor === null ? null : "https://lakeview.test/api/v1/live-rows?cursor={$nextCursor}"],
        'meta' => ['path' => 'https://lakeview.test/api/v1/live-rows', 'per_page' => 100, 'next_cursor' => $nextCursor, 'prev_cursor' => null],
    ];
}

/** A Viewer Row as `/v1/videos/{video}/viewers` answers it. */
function viewerRow(string $id = 'row-1', string $viewerRef = 'member-1', int $liveSeconds = 60, int $onDemandSeconds = 12, ?string $changedAt = '2026-11-21T02:00:00Z'): array
{
    return [
        'id' => $id,
        'type' => 'viewer-rows',
        'attributes' => [
            'viewer_ref' => $viewerRef,
            'live_seconds_watched' => $liveSeconds,
            'on_demand_seconds_watched' => $onDemandSeconds,
            'changed_at' => $changedAt,
        ],
    ];
}

/** @param  list<array<string, mixed>>  $rows */
function viewerRowPage(array $rows, ?string $nextCursor): array
{
    return [
        'data' => $rows,
        'links' => ['first' => null, 'last' => null, 'prev' => null, 'next' => $nextCursor === null ? null : "https://lakeview.test/api/v1/videos/vid-1/viewers?cursor={$nextCursor}"],
        'meta' => ['path' => 'https://lakeview.test/api/v1/videos/vid-1/viewers', 'per_page' => 100, 'next_cursor' => $nextCursor, 'prev_cursor' => null],
    ];
}

/** Video Totals as `/v1/videos/{video}/totals` answers them. The live part's shares are null until the live has ended. */
function videoTotalsEnvelope(): array
{
    return [
        'data' => [
            'id' => 'vid-1',
            'type' => 'video-totals',
            'attributes' => [
                'live' => ['viewers' => 4, 'plays' => 5, 'minutes_watched' => 20, 'completion_rate' => null, 'average_percent_watched' => null],
                'on_demand' => ['viewers' => 7, 'plays' => 9, 'minutes_watched' => 32.5, 'completion_rate' => 0.25, 'average_percent_watched' => 0.5],
                'whole' => ['viewers' => 9, 'plays' => 14, 'minutes_watched' => 52.5, 'completion_rate' => 0.25, 'average_percent_watched' => 0.5],
            ],
        ],
    ];
}
