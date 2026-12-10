<?php

declare(strict_types=1);

/** The custom field values the video and live stream fixtures carry. */
const CUSTOM_FIELDS = ['partner' => 'Acme', 'score' => 4, 'speakers' => ['Ann', 'Bo']];

/**
 * `pollAfter` sets the operation's own `poll_after_seconds`, which wins when set.
 * `metaPollAfter` sets the top-level `meta.poll_after_seconds`, used when the first is null.
 *
 * @param  array<string, mixed>|null  $result
 * @param  array{class?: string|null, reason?: string|null}|null  $error
 */
function operationEnvelope(
    string $status,
    ?int $pollAfter = null,
    ?array $result = null,
    ?array $error = null,
    string $id = 'op-1',
    string $type = 'media.transcode',
    ?int $metaPollAfter = null,
    ?string $statusReason = null,
): array {
    return [
        'data' => [
            'id' => $id,
            'type' => 'operations',
            'attributes' => [
                'type' => $type,
                'status' => $status,
                'status_reason' => $statusReason,
                'progress' => [
                    'percentage' => 0,
                    'stages' => ['transcode' => ['status' => 'pending', 'percentage' => 0]],
                ],
                'result' => $result,
                'error' => $error,
                'poll_after_seconds' => $pollAfter,
            ],
        ],
        'meta' => ['poll_after_seconds' => $metaPollAfter],
    ];
}

/**
 * @param  array<string, mixed>  $attrOverrides
 * @return array<string, mixed>
 */
function videoEnvelope(array $attrOverrides = []): array
{
    return [
        'data' => [
            'id' => 'vid-1',
            'type' => 'videos',
            'attributes' => array_merge([
                'title' => 'Product demo',
                'description' => 'A short walkthrough',
                'status' => 'ready',
                'origin' => 'uploaded',
                'live_stream_id' => null,
                'archived_at' => null,
                'archived_reason' => null,
                'replaced_at' => null,
                'orientation' => 'landscape',
                'duration' => 142,
                'resolution_width' => 1920,
                'resolution_height' => 1080,
                'file_size' => 8_388_608,
                'mime_type' => 'video/mp4',
                'processing_status' => 'completed',
                'processing_stages' => null,
                'folder_id' => null,
                'thumbnail_url' => 'https://media.example.test/thumbnails/thumbnail.jpg?X-Amz-Signature=abc',
                'tags' => ['onboarding', 'product-demo'],
                'team_id' => 42,
                'created_by' => ['type' => 'api_key', 'id' => 7],
                'custom_fields' => CUSTOM_FIELDS,
                'field_schema_id' => 12,
                'not_matching_fields' => [],
                'created_at' => '2025-01-15T10:00:00Z',
                'updated_at' => '2025-01-15T10:05:00Z',
            ], $attrOverrides),
            'relationships' => [
                'renditions' => [
                    'data' => [
                        ['id' => 'rnd-1', 'type' => 'renditions'],
                        ['id' => 'rnd-2', 'type' => 'renditions'],
                    ],
                ],
                'assets' => [
                    'data' => [
                        ['id' => 'ast-1', 'type' => 'assets'],
                    ],
                ],
                'latest_processing_job' => [
                    'data' => ['id' => 'job-99', 'type' => 'processing-jobs'],
                ],
            ],
            'meta' => [
                'available_actions' => ['reprocess_video', 'archive_video'],
            ],
        ],
    ];
}

function audioTrackEnvelope(array $attrOverrides = []): array
{
    return [
        'data' => [
            'id' => 'at-2',
            'type' => 'audio-tracks',
            'attributes' => array_merge([
                'key' => 'audio_1',
                'label' => 'French dub',
                'language' => 'fr',
                'is_primary' => false,
                'is_playable' => false,
            ], $attrOverrides),
        ],
    ];
}

/**
 * One `GET /search` result row, the spec's SearchMoment shape.
 *
 * @return array<string, mixed>
 */
function searchMoment(string $videoId, string $text, float $startSeconds): array
{
    return [
        'video_id' => $videoId,
        'video_title' => 'Quarterly planning',
        'audio_track_id' => null,
        'track_label' => null,
        'language' => 'en',
        'start_seconds' => $startSeconds,
        'end_seconds' => $startSeconds + 4.0,
        'text' => $text,
        'score' => 0.87,
        'deep_link' => "https://withlakeview.com/videos/{$videoId}?t={$startSeconds}",
    ];
}

function assetResource(string $id, string $type, ?string $language, ?int $ordinal): array
{
    return [
        'id' => $id,
        'type' => 'assets',
        'attributes' => [
            'type' => $type,
            'language' => $language,
            'ordinal' => $ordinal,
            'status' => 'ready',
            'origin' => 'manual',
        ],
    ];
}

function importEnvelope(string $status, array $rollup, array $failures = []): array
{
    return [
        'data' => [
            'id' => 'op-import-1',
            'type' => 'imports',
            'attributes' => [
                'type' => 'import',
                'status' => $status,
                'rollup' => $rollup,
                'video_ids' => ['vid-1', 'vid-2'],
                'failures' => $failures,
                'team_id' => 42,
                'created_by' => ['type' => 'api_key', 'id' => 7],
            ],
        ],
        'meta' => [
            'poll_after_seconds' => 3,
        ],
    ];
}

function renditionResource(string $id, string $kind, string $label, int $bitrate): array
{
    return [
        'id' => $id,
        'type' => 'renditions',
        'attributes' => [
            'kind' => $kind,
            'resolution_label' => $label,
            'bitrate' => $bitrate,
            'status' => 'ready',
        ],
    ];
}

function playbackEnvelope(array $attrOverrides = []): array
{
    return [
        'data' => [
            'id' => 'vid-1',
            'type' => 'playbacks',
            'attributes' => array_merge([
                'playable' => true,
                'playlist_url' => 'https://play.test/signed-token-abc/published/v1/master.m3u8',
                'storyboard_url' => 'https://play.test/signed-token-abc/published/v1/storyboard.vtt',
                'chapters_url' => 'https://play.test/signed-token-abc/published/v1/chapters.vtt',
                'chapters_json_url' => 'https://play.test/signed-token-abc/published/v1/chapters.json',
                'captions' => [['language' => 'en', 'label' => 'English', 'url' => 'https://play.test/signed-token-abc/published/v1/captions/en.vtt']],
                'audio_tracks' => [],
                'token' => 'signed-token-abc',
            ], $attrOverrides),
        ],
    ];
}

/**
 * One page of the video list, shaped like the folder list, plus the count of ready videos the
 * video list adds. Here every listed video counts as ready.
 *
 * @param  list<array<string, mixed>>  $videos
 * @return array<string, mixed>
 */
function videoListPage(array $videos, int $page = 1, int $lastPage = 1): array
{
    $answer = listPage($videos, $page, $lastPage, 'https://lakeview.test/api/v1/videos');
    $answer['meta']['ready_total'] = $answer['meta']['total'];

    return $answer;
}

/**
 * A watch link as the list returns it. Pass a url to get the one-time create response.
 *
 * @return array<string, mixed>
 */
function watchLinkResource(string $id = 'wl-1', ?string $url = null): array
{
    $attributes = [
        'label' => 'Client review',
        'viewer_watermark' => 'client@example.com',
        'team_id' => 42,
        'created_by' => ['type' => 'api_key', 'id' => 7],
        'status' => 'active',
        'expires_at' => '2026-07-08T09:00:00Z',
        'last_accessed_at' => null,
        'created_at' => '2026-07-01T09:00:00Z',
    ];

    if ($url !== null) {
        $attributes['url'] = $url;
    }

    return ['id' => $id, 'type' => 'watch-links', 'attributes' => $attributes];
}

/**
 * @return array<string, mixed>
 */
function tagsEnvelope(): array
{
    return ['data' => [
        ['id' => 'onboarding', 'type' => 'tags', 'attributes' => ['name' => 'onboarding', 'team_id' => 42, 'created_by' => ['type' => 'api_key', 'id' => 7]]],
        ['id' => 'product-demo', 'type' => 'tags', 'attributes' => ['name' => 'product-demo', 'team_id' => 42, 'created_by' => null]],
    ]];
}

/** @param  list<array{start: int|float, end: int|float, title: string, description: ?string}>|null  $chapters */
function chaptersEnvelope(?array $chapters = null): array
{
    return [
        'data' => [
            'id' => 'vid-1',
            'type' => 'chapters',
            'attributes' => [
                'chapters' => $chapters ?? [
                    ['start' => 0, 'end' => 90.5, 'title' => 'Welcome', 'description' => null],
                    ['start' => 90.5, 'end' => 600, 'title' => 'Product demo', 'description' => 'Maya shows the new dashboard.'],
                ],
            ],
        ],
    ];
}

/**
 * A Video's Public Link. Every response carries its `url`.
 *
 * @return array<string, mixed>
 */
function publicLinkResource(string $id = 'pl-1'): array
{
    return ['id' => $id, 'type' => 'public-links', 'attributes' => [
        'team_id' => 42,
        'created_by' => ['type' => 'api_key', 'id' => 7],
        'url' => 'https://play.withlakeview.com/watch/abc',
        'last_accessed_at' => null,
        'created_at' => '2026-07-01T09:00:00Z',
    ]];
}
