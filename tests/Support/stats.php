<?php

declare(strict_types=1);

/** A Daily Row as `/v1/stats/daily` answers it. */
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
