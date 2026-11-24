<?php

declare(strict_types=1);

/**
 * The whole `GET /videos/{id}/export` body, and also `meta.manifest` in
 * `GET /exports/{id}`.
 *
 * @param  list<array{key: string, url: string, kind?: string, video_id?: string}>  $objectSpecs
 */
function exportManifestBody(array $objectSpecs, string $scope = 'video', int $expiresIn = 3600): array
{
    return [
        'export' => [
            'scope' => $scope,
            'tiers' => [],
            'expires_in_seconds' => $expiresIn,
        ],
        'counts' => [
            'videos' => 1,
            'objects' => count($objectSpecs),
        ],
        'videos' => [
            ['id' => 'vid-1', 'title' => 'clip.mp4', 'description' => null],
        ],
        'objects' => array_map(static fn (array $s): array => [
            'video_id' => $s['video_id'] ?? 'vid-1',
            'kind' => $s['kind'] ?? 'source',
            'type' => null,
            'language' => null,
            'key' => $s['key'],
            'url' => $s['url'],
        ], $objectSpecs),
    ];
}

/**
 * @param  array<string, mixed>|null  $manifest  The manifest as the API sends it, or null while the export runs.
 */
function exportPollEnvelope(
    string $status,
    ?array $manifest = null,
    ?int $pollAfter = 3,
    string $id = 'exp-1',
    ?string $error = null,
): array {
    return [
        'data' => [
            'id' => $id,
            'type' => 'exports',
            'attributes' => [
                'type' => 'export',
                'status' => $status,
                'rollup' => ['videos' => 1, 'objects' => 1],
                'error' => $error,
                'team_id' => 42,
                'created_by' => ['type' => 'api_key', 'id' => 7],
            ],
        ],
        'meta' => [
            'poll_after_seconds' => $pollAfter,
            'manifest' => $manifest,
        ],
    ];
}

function createExportEnvelope(string $id = 'exp-1'): array
{
    return [
        'data' => [
            'id' => $id,
            'type' => 'exports',
            'attributes' => [
                'type' => 'export',
                'status' => 'queued',
                'rollup' => ['videos' => 0, 'objects' => 0],
                'error' => null,
                'team_id' => 42,
                'created_by' => ['type' => 'api_key', 'id' => 7],
            ],
        ],
        'meta' => [
            'poll_after_seconds' => 3,
            'manifest' => null,
        ],
    ];
}
