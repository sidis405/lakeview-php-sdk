<?php

declare(strict_types=1);

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request as PsrRequest;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Tests\Support\OpenApiSpec;
use Lakeview\Sdk\Tests\TestCase;

uses(TestCase::class)->in('Feature');

function fakeConnector(?int $tries = null, ?int $retryInterval = null): LakeviewConnector
{
    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $connector->tries = $tries ?? $connector->tries;
    $connector->retryInterval = $retryInterval ?? $connector->retryInterval;

    return $connector;
}

/**
 * Stubs every presigned storage URL. A PUT answers with the next ETag (`put-etag-1`, `put-etag-2`, ...);
 * a GET answers with `content-for:{url}`. A URL listed in `$failuresByUrl` fails that many
 * times first, with `$failureStatus`, or as a refused connection when it is null.
 *
 * @param  array<string, int>  $failuresByUrl
 */
function fakeStorage(array $failuresByUrl = [], ?int $failureStatus = 503): void
{
    $etags = 0;
    $attempts = storageAttemptLog();
    $attempts->exchangeArray([]);

    Http::fake(['storage.test/*' => function (Request $request) use (&$failuresByUrl, $failureStatus, &$etags, $attempts) {
        $url = $request->url();
        $attempts[] = $url;

        if (($failuresByUrl[$url] ?? 0) > 0) {
            $failuresByUrl[$url]--;

            if ($failureStatus === null) {
                throw new ConnectException("cURL error 7: refused for {$url}", new PsrRequest($request->method(), $url));
            }

            return Http::response('', $failureStatus);
        }

        if ($request->method() === 'PUT') {
            return Http::response('', 200, ['ETag' => 'put-etag-'.(++$etags)]);
        }

        return Http::response("content-for:{$url}", 200);
    }]);
}

/**
 * Http::recorded() only sees requests that got a response, so refused ones are counted here.
 *
 * @return ArrayObject<int, string>
 */
function storageAttemptLog(): ArrayObject
{
    static $log = new ArrayObject;

    return $log;
}

/** Every storage request sent, refused ones included. */
function storageAttempts(): int
{
    return count(storageAttemptLog());
}

/**
 * Storage requests that succeeded, in the order they were sent.
 *
 * @return list<array{url: string, contentLength: int, content: string, streamClass: class-string, streamSize: int|null}>
 */
function storageCalls(): array
{
    return Http::recorded(static fn (Request $request, Response $response): bool => $response->successful())
        ->map(static function (array $pair): array {
            [$request] = $pair;
            $body = $request->toPsrRequest()->getBody();

            return [
                'url' => $request->url(),
                'contentLength' => (int) $request->toPsrRequest()->getHeaderLine('Content-Length'),
                'content' => $request->body(),
                'streamClass' => $body::class,
                'streamSize' => $body->getSize(),
            ];
        })
        ->values()
        ->all();
}

/**
 * A 10-byte temp file split into 3 parts at part_size 4 → 4 / 4 / 2 bytes.
 */
function tempUploadFile(string $content = '0123456789', string $suffix = '.mp4'): string
{
    $path = sys_get_temp_dir().'/lkv-upload-'.bin2hex(random_bytes(6)).$suffix;
    file_put_contents($path, $content);
    register_shutdown_function(static fn (): bool => @unlink($path));

    return $path;
}

/**
 * A bare resource object, with no `data` wrapper.
 *
 * @return array<string, mixed>
 */
function uploadSessionResource(array $attrOverrides = []): array
{
    return [
        'id' => 'u-1',
        'type' => 'upload-sessions',
        'attributes' => array_merge([
            'file_name' => 'clip.mp4',
            'content_type' => 'video/mp4',
            'file_size' => 10,
            'part_size' => 4,
            'total_parts' => 3,
            'status' => 'uploading',
            'video_id' => null,
            'created_at' => '2025-01-01T00:00:00Z',
            'updated_at' => '2025-01-01T00:00:00Z',
        ], $attrOverrides),
    ];
}

/**
 * @param  list<int>  $presignedPartNumbers
 * @param  list<array{part_number: int, etag: string}>  $completedParts
 * @return array<string, mixed>
 */
function uploadPlanEnvelope(array $presignedPartNumbers, array $completedParts = [], int $partSize = 4, int $totalParts = 3): array
{
    return [
        'data' => uploadSessionResource(),
        'meta' => [
            'part_size' => $partSize,
            'total_parts' => $totalParts,
            'presigned_urls' => array_map(static fn (int $n): array => [
                'part_number' => $n,
                'url' => "https://storage.test/uploads/u-1/parts/{$n}",
            ], $presignedPartNumbers),
            'completed_parts' => $completedParts,
        ],
    ];
}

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
                'archived_at' => null,
                'archived_reason' => null,
                'orientation' => 'landscape',
                'duration' => 142,
                'resolution_width' => 1920,
                'resolution_height' => 1080,
                'file_size' => 8_388_608,
                'mime_type' => 'video/mp4',
                'processing_status' => 'completed',
                'processing_stages' => null,
                'folder_id' => null,
                'tags' => ['onboarding', 'product-demo'],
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
                'latestProcessingJob' => [
                    'data' => ['id' => 'job-99', 'type' => 'processing_jobs'],
                ],
            ],
            'meta' => [
                'available_actions' => ['reprocess_video', 'archive_video'],
            ],
        ],
    ];
}

function storageEnvelope(array $attributes = []): array
{
    return [
        'data' => [
            'id' => 'storage-status',
            'type' => 'storage-status',
            'attributes' => array_merge([
                'level_bytes' => 10_737_418_240,
                'ledger_bytes' => 10_737_418_240,
                'drift_bytes' => 0,
                'in_sync' => true,
                'synced_at' => '2026-06-22T08:00:00Z',
            ], $attributes),
        ],
    ];
}

function usageEnvelope(array $attributes = []): array
{
    return [
        'data' => [
            'id' => 'account-usage',
            'type' => 'account-usage',
            'attributes' => array_merge([
                'meters' => [
                    ['label' => 'Storage', 'meter' => 'storage', 'used' => 10_737_418_240, 'cap' => 107_374_182_400, 'unlimited' => false, 'projected' => null, 'projected_overage' => false],
                    ['label' => 'Processing', 'meter' => 'processing', 'used' => 42, 'cap' => 1000, 'unlimited' => false, 'projected' => 60, 'projected_overage' => false],
                ],
                'entitlements' => [
                    'live_streaming' => true,
                ],
            ], $attributes),
        ],
    ];
}

function tokenResource(string $id, string $name, array $abilities, ?string $plaintext = null): array
{
    $attributes = [
        'name' => $name,
        'abilities' => $abilities,
        'last_used_at' => '2026-06-20T12:00:00Z',
        'created_at' => '2026-06-01T09:00:00Z',
    ];

    if ($plaintext !== null) {
        $attributes['token'] = $plaintext;
    }

    return [
        'id' => $id,
        'type' => 'api-tokens',
        'attributes' => $attributes,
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
            ],
        ],
        'meta' => [
            'poll_after_seconds' => 3,
            'manifest' => null,
        ],
    ];
}

function liveStreamResource(array $attributeOverrides = [], array $overrides = []): array
{
    return array_merge([
        'id' => 'ls-1',
        'type' => 'live-streams',
        'attributes' => array_merge([
            'title' => 'Launch keynote',
            'status' => 'live',
            'feeder_kind' => 'encoder',
            'video_id' => null,
            'watch_url' => 'https://watch.test/ls-1',
            'video_url' => null,
            'dvr_mode' => true,
            'latency_tier' => 'normal',
            'feed_connected' => true,
            'scheduled_start_at' => null,
            'feed_last_seen_at' => '2025-01-15T10:01:00Z',
            'reserved_at' => '2025-01-15T09:59:00Z',
            'feed_connected_at' => '2025-01-15T10:00:30Z',
            'went_live_at' => '2025-01-15T10:01:00Z',
            'ended_at' => null,
            'archived_at' => null,
            'created_at' => '2025-01-15T09:59:00Z',
            'updated_at' => '2025-01-15T10:01:00Z',
        ], $attributeOverrides),
    ], $overrides);
}

function liveStreamEnvelope(array $attributeOverrides = []): array
{
    return ['data' => liveStreamResource($attributeOverrides)];
}

function importEnvelope(string $status, array $rollup): array
{
    return [
        'data' => [
            'id' => 'op-import-1',
            'type' => 'imports',
            'attributes' => [
                'type' => 'import',
                'status' => $status,
                'rollup' => $rollup,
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
            'type' => 'playback',
            'attributes' => array_merge([
                'playable' => true,
                'playlist_url' => 'https://play.test/signed-token-abc/published/v1/master.m3u8',
                'storyboard_url' => 'https://play.test/signed-token-abc/published/v1/storyboard.vtt',
                'chapters_url' => 'https://play.test/signed-token-abc/published/v1/chapters.vtt',
                'chapters_json_url' => 'https://play.test/signed-token-abc/published/v1/chapters.json',
                'captions' => [['language' => 'en', 'label' => 'English', 'url' => 'https://play.test/signed-token-abc/published/v1/captions/en.vtt']],
                'token' => 'signed-token-abc',
            ], $attrOverrides),
        ],
    ];
}

function webhookEndpointResource(array $attributeOverrides = []): array
{
    return [
        'id' => 'whe-1',
        'type' => 'webhook-endpoints',
        'attributes' => array_merge([
            'url' => 'https://example.com/webhooks/lakeview',
            'subscriptions' => ['video.*', 'upload.completed'],
            'status' => 'active',
            'is_default' => false,
            'created_at' => '2025-01-15T10:00:00+00:00',
            'updated_at' => '2025-01-15T10:05:00+00:00',
        ], $attributeOverrides),
    ];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function folderResource(string $id = '7', string $name = 'drafts', ?int $parentId = null, array $overrides = []): array
{
    return array_merge([
        'id' => $id,
        'type' => 'folders',
        'attributes' => [
            'name' => $name,
            'parent_id' => $parentId,
            'created_at' => '2025-01-15T10:00:00Z',
            'updated_at' => '2025-01-15T10:05:00Z',
        ],
    ], $overrides);
}

/**
 * One page of the folder list, with the pagination fields the server always sends.
 *
 * @param  list<array<string, mixed>>  $folders
 * @return array<string, mixed>
 */
function folderListPage(array $folders, int $page = 1, int $lastPage = 1): array
{
    return listPage($folders, $page, $lastPage, 'https://lakeview.test/api/v1/folders');
}

/**
 * One page of the video list, shaped like the folder list.
 *
 * @param  list<array<string, mixed>>  $videos
 * @return array<string, mixed>
 */
function videoListPage(array $videos, int $page = 1, int $lastPage = 1): array
{
    return listPage($videos, $page, $lastPage, 'https://lakeview.test/api/v1/videos');
}

/**
 * @param  list<array<string, mixed>>  $items
 * @return array<string, mixed>
 */
function listPage(array $items, int $page, int $lastPage, string $path): array
{
    return [
        'data' => $items,
        'links' => ['first' => null, 'last' => null, 'prev' => null, 'next' => null],
        'meta' => [
            'current_page' => $page,
            'from' => $items === [] ? null : 1,
            'last_page' => $lastPage,
            'links' => [],
            'path' => $path,
            'per_page' => 25,
            'to' => $items === [] ? null : count($items),
            'total' => count($items),
        ],
    ];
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
 * A folder share link as the list returns it. Pass a url to get the one-time create response.
 *
 * @return array<string, mixed>
 */
function folderShareLinkResource(string $id = 'fsl-1', ?string $url = null): array
{
    $attributes = [
        'label' => 'Team review',
        'status' => 'active',
        'expires_at' => null,
        'last_accessed_at' => '2026-07-02T09:00:00Z',
        'created_at' => '2026-07-01T09:00:00Z',
    ];

    if ($url !== null) {
        $attributes['url'] = $url;
    }

    return ['id' => $id, 'type' => 'folder-share-links', 'attributes' => $attributes];
}

function webhookDeadLetterResource(string $id = 'dl-1'): array
{
    return [
        'id' => $id,
        'type' => 'webhook-dead-letters',
        'attributes' => [
            'event_id' => 'evt-7',
            'event_type' => 'video.created',
            'attempt_count' => 5,
            'error_history' => [
                ['attempt' => 1, 'status_code' => null, 'error_message' => 'timeout', 'occurred_at' => '2025-02-01T07:00:00+00:00'],
                ['attempt' => 2, 'status_code' => 503, 'error_message' => null, 'occurred_at' => '2025-02-01T07:30:00+00:00'],
            ],
            'payload' => ['data' => ['type' => 'video', 'id' => 'vid-1']],
            'created_at' => '2025-02-01T08:00:00+00:00',
        ],
    ];
}

function webhookDeliveryAttemptResource(string $id, array $attributeOverrides = []): array
{
    return [
        'id' => $id,
        'type' => 'webhook-delivery-attempts',
        'attributes' => array_merge([
            'event_id' => 'evt-7',
            'attempt_number' => 1,
            'http_status_code' => 200,
            'response_time_ms' => 142,
            'error_message' => null,
            'created_at' => '2025-02-01T08:00:00+00:00',
        ], $attributeOverrides),
    ];
}

/**
 * @return array<string, mixed>
 */
function tagsEnvelope(): array
{
    return ['data' => [
        ['id' => 'onboarding', 'type' => 'tags', 'attributes' => ['name' => 'onboarding']],
        ['id' => 'product-demo', 'type' => 'tags', 'attributes' => ['name' => 'product-demo']],
    ]];
}

/**
 * @return array<string, mixed>
 */
function capabilitiesEnvelope(): array
{
    return [
        'data' => [
            [
                'id' => 'show_video',
                'type' => 'capabilities',
                'attributes' => [
                    'ability' => 'videos:read',
                    'feature' => null,
                    'cost_model' => ['meters' => []],
                    'operation' => ['method' => 'GET', 'path' => '/v1/videos/{video}'],
                ],
            ],
        ],
    ];
}

expect()->extend('toMatchResponseSchema', function (string $method, string $path, int $status) {
    $result = OpenApiSpec::validateResponse($this->value, $method, $path, $status);

    expect($result->isValid())->toBeTrue(OpenApiSpec::explain($result));

    return $this;
});

/**
 * Every PHP file under a directory, as a path from the repo root, for the arch tests.
 *
 * @return list<string>
 */
function sourceFiles(string $directory = 'src'): array
{
    $root = dirname(__DIR__);
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/{$directory}", FilesystemIterator::SKIP_DOTS));

    $paths = [];
    foreach ($files as $file) {
        if ($file->getExtension() === 'php') {
            $paths[] = substr($file->getPathname(), strlen($root) + 1);
        }
    }
    sort($paths);

    return $paths;
}
