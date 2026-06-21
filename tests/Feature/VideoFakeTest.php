<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\PaginatedCollection;
use Lakeview\Sdk\Data\RenditionData;
use Lakeview\Sdk\Data\VideoData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Requests\Videos\GetVideoRequest;
use Lakeview\Sdk\Requests\Videos\ListVideoRenditionsRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

// ---------------------------------------------------------------------------
// Fixtures
// ---------------------------------------------------------------------------

function videoEnvelope(array $overrides = []): array
{
    return array_merge([
        'data' => [
            'id' => 'vid-1',
            'type' => 'videos',
            'attributes' => [
                'source_fetch_in_progress' => false,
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
                'created_at' => '2025-01-15T10:00:00Z',
                'updated_at' => '2025-01-15T10:05:00Z',
            ],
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
    ], $overrides);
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

// ---------------------------------------------------------------------------
// GetVideoRequest — single-resource flattening
// ---------------------------------------------------------------------------

it('flattens the JSON:API envelope so consumers read flat fields', function (): void {
    Saloon::fake([
        GetVideoRequest::class => MockResponse::make(videoEnvelope(), 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $video = $connector->send(new GetVideoRequest('vid-1'))->dto();

    expect($video)->toBeInstanceOf(VideoData::class)
        ->and($video->id)->toBe('vid-1')
        ->and($video->title)->toBe('Product demo')
        ->and($video->description)->toBe('A short walkthrough')
        ->and($video->status)->toBe('ready')
        ->and($video->duration)->toBe(142)
        ->and($video->resolutionWidth)->toBe(1920)
        ->and($video->resolutionHeight)->toBe(1080)
        ->and($video->fileSize)->toBe(8_388_608)
        ->and($video->mimeType)->toBe('video/mp4')
        ->and($video->processingStatus)->toBe('completed')
        ->and($video->orientation)->toBe('landscape')
        ->and($video->sourceFetchInProgress)->toBeFalse()
        ->and($video->createdAt)->toBe('2025-01-15T10:00:00Z')
        ->and($video->updatedAt)->toBe('2025-01-15T10:05:00Z');
});

it('exposes meta.available_actions as a flat array on the DTO', function (): void {
    Saloon::fake([
        GetVideoRequest::class => MockResponse::make(videoEnvelope(), 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $video = $connector->send(new GetVideoRequest('vid-1'))->dto();

    expect($video->availableActions)->toBe(['reprocess_video', 'archive_video']);
});

// ---------------------------------------------------------------------------
// Relationships — resource identifiers
// ---------------------------------------------------------------------------

it('exposes relationship resource-identifier IDs as typed arrays', function (): void {
    Saloon::fake([
        GetVideoRequest::class => MockResponse::make(videoEnvelope(), 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $video = $connector->send(new GetVideoRequest('vid-1'))->dto();

    expect($video->renditionIds)->toBe(['rnd-1', 'rnd-2'])
        ->and($video->assetIds)->toBe(['ast-1'])
        ->and($video->latestProcessingJobId)->toBe('job-99');
});

it('sets renditions to an empty array when included is absent', function (): void {
    Saloon::fake([
        GetVideoRequest::class => MockResponse::make(videoEnvelope(), 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $video = $connector->send(new GetVideoRequest('vid-1'))->dto();

    expect($video->renditions)->toBe([]);
});

// The server omits the 'relationships' key entirely on a plain GET without
// ?include= (VideoApiReadTest::the base document omits relationships and
// included). The SDK must handle the absent key with empty defaults.
it('has empty relationship fields when the server omits relationships (default response shape)', function (): void {
    Saloon::fake([
        GetVideoRequest::class => MockResponse::make([
            'data' => [
                'id' => 'vid-1',
                'type' => 'videos',
                'attributes' => [
                    'source_fetch_in_progress' => false,
                    'title' => 'Product demo',
                    'description' => null,
                    'status' => 'ready',
                    'archived_at' => null,
                    'archived_reason' => null,
                    'orientation' => null,
                    'duration' => null,
                    'resolution_width' => null,
                    'resolution_height' => null,
                    'file_size' => null,
                    'mime_type' => null,
                    'processing_status' => null,
                    'processing_stages' => null,
                    'created_at' => '2025-01-15T10:00:00Z',
                    'updated_at' => '2025-01-15T10:05:00Z',
                ],
                'meta' => ['available_actions' => ['reprocess_video']],
                // no 'relationships' key — matches the server's default GET shape
            ],
        ], 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $video = $connector->send(new GetVideoRequest('vid-1'))->dto();

    expect($video->renditionIds)->toBe([])
        ->and($video->assetIds)->toBe([])
        ->and($video->latestProcessingJobId)->toBeNull()
        ->and($video->renditions)->toBe([]);
});

// ---------------------------------------------------------------------------
// Compound document — hydrate included resources into typed DTOs
// ---------------------------------------------------------------------------

it('hydrates included renditions into typed RenditionData DTOs', function (): void {
    $envelope = videoEnvelope();
    $envelope['included'] = [
        renditionResource('rnd-1', 'hls', '1080p', 5_000_000),
        renditionResource('rnd-2', 'hls', '720p', 2_500_000),
    ];

    Saloon::fake([
        GetVideoRequest::class => MockResponse::make($envelope, 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $video = $connector->send(new GetVideoRequest('vid-1'))->dto();

    expect($video->renditions)->toHaveCount(2);

    $first = $video->renditions[0];
    expect($first)->toBeInstanceOf(RenditionData::class)
        ->and($first->id)->toBe('rnd-1')
        ->and($first->kind)->toBe('hls')
        ->and($first->resolutionLabel)->toBe('1080p')
        ->and($first->bitrate)->toBe(5_000_000)
        ->and($first->status)->toBe('ready');

    $second = $video->renditions[1];
    expect($second)->toBeInstanceOf(RenditionData::class)
        ->and($second->id)->toBe('rnd-2')
        ->and($second->resolutionLabel)->toBe('720p');
});

it('only hydrates included resources that are referenced in the relationships', function (): void {
    $envelope = videoEnvelope();
    // Include an extra rendition not referenced in relationships
    $envelope['included'] = [
        renditionResource('rnd-1', 'hls', '1080p', 5_000_000),
        renditionResource('rnd-99', 'hls', '480p', 1_000_000), // not in relationships
    ];

    Saloon::fake([
        GetVideoRequest::class => MockResponse::make($envelope, 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $video = $connector->send(new GetVideoRequest('vid-1'))->dto();

    // Only rnd-1 is in relationships.renditions, so only one hydrated
    expect($video->renditions)->toHaveCount(1)
        ->and($video->renditions[0]->id)->toBe('rnd-1');
});

// ---------------------------------------------------------------------------
// DTO envelope-leak guard
// ---------------------------------------------------------------------------

it('does not expose raw JSON:API envelope fields on VideoData', function (): void {
    $video = VideoData::fromJsonApi([
        'id' => 'vid-x',
        'type' => 'videos',
        'attributes' => [
            'title' => 'Test',
            'status' => 'ready',
            'source_fetch_in_progress' => false,
            'created_at' => '2025-01-01T00:00:00Z',
            'updated_at' => '2025-01-01T00:00:00Z',
        ],
    ]);

    // toArray() is the serialization path consumers use; the envelope must not
    // bleed through it so downstream code never sees data/type/attributes.
    $keys = array_keys($video->toArray());

    expect($keys)->not->toContain('type')
        ->and($keys)->not->toContain('attributes')
        ->and($keys)->not->toContain('relationships')
        ->and($keys)->not->toContain('data');
});

// ---------------------------------------------------------------------------
// ListVideoRenditionsRequest — paginated collection
// ---------------------------------------------------------------------------

it('flattens a renditions list response into a paginated collection of flat DTOs', function (): void {
    Saloon::fake([
        ListVideoRenditionsRequest::class => MockResponse::make([
            'data' => [
                renditionResource('rnd-1', 'hls', '1080p', 5_000_000),
                renditionResource('rnd-2', 'hls', '720p', 2_500_000),
            ],
        ], 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $page = $connector->send(new ListVideoRenditionsRequest('vid-1'))->dto();

    expect($page)->toBeInstanceOf(PaginatedCollection::class)
        ->and($page->items)->toHaveCount(2);

    $item = $page->items[0];
    expect($item)->toBeInstanceOf(RenditionData::class)
        ->and($item->id)->toBe('rnd-1')
        ->and($item->kind)->toBe('hls')
        ->and($item->resolutionLabel)->toBe('1080p')
        ->and($item->bitrate)->toBe(5_000_000)
        ->and($item->status)->toBe('ready');
});

it('reads top-level links from the envelope into paginated collection fields', function (): void {
    Saloon::fake([
        ListVideoRenditionsRequest::class => MockResponse::make([
            'data' => [
                renditionResource('rnd-1', 'hls', '1080p', 5_000_000),
            ],
            'links' => [
                'first' => 'https://example.test/api/v1/videos/vid-1/renditions?page=1',
                'last' => 'https://example.test/api/v1/videos/vid-1/renditions?page=5',
                'prev' => 'https://example.test/api/v1/videos/vid-1/renditions?page=2',
                'next' => 'https://example.test/api/v1/videos/vid-1/renditions?page=4',
            ],
            'meta' => [
                'total' => 42,
                'per_page' => 10,
                'current_page' => 3,
            ],
        ], 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $page = $connector->send(new ListVideoRenditionsRequest('vid-1'))->dto();

    expect($page->nextUrl)->toBe('https://example.test/api/v1/videos/vid-1/renditions?page=4')
        ->and($page->prevUrl)->toBe('https://example.test/api/v1/videos/vid-1/renditions?page=2')
        ->and($page->firstUrl)->toBe('https://example.test/api/v1/videos/vid-1/renditions?page=1')
        ->and($page->lastUrl)->toBe('https://example.test/api/v1/videos/vid-1/renditions?page=5')
        ->and($page->total)->toBe(42)
        ->and($page->perPage)->toBe(10)
        ->and($page->currentPage)->toBe(3);
});

it('sets all pagination fields to null when links and meta are absent', function (): void {
    Saloon::fake([
        ListVideoRenditionsRequest::class => MockResponse::make([
            'data' => [],
        ], 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $page = $connector->send(new ListVideoRenditionsRequest('vid-1'))->dto();

    expect($page->nextUrl)->toBeNull()
        ->and($page->prevUrl)->toBeNull()
        ->and($page->firstUrl)->toBeNull()
        ->and($page->lastUrl)->toBeNull()
        ->and($page->total)->toBeNull()
        ->and($page->perPage)->toBeNull()
        ->and($page->currentPage)->toBeNull();
});

// ---------------------------------------------------------------------------
// VideosResource — facade entry point
// ---------------------------------------------------------------------------

it('resolves the correct endpoint for GetVideoRequest', function (): void {
    $connector = new LakeviewConnector('https://example.test/api/v1');
    $pending = $connector->createPendingRequest(new GetVideoRequest('abc-123'));

    expect($pending->getUrl())->toBe('https://example.test/api/v1/videos/abc-123');
});

it('resolves the correct endpoint for ListVideoRenditionsRequest', function (): void {
    $connector = new LakeviewConnector('https://example.test/api/v1');
    $pending = $connector->createPendingRequest(new ListVideoRenditionsRequest('abc-123'));

    expect($pending->getUrl())->toBe('https://example.test/api/v1/videos/abc-123/renditions');
});

// ---------------------------------------------------------------------------
// VideosResource — error handling
// ---------------------------------------------------------------------------

it('throws when the server returns a 404 error envelope for videos()->get()', function (): void {
    Saloon::fake([
        GetVideoRequest::class => MockResponse::make(
            ['errors' => [['status' => '404', 'detail' => 'Not Found']]],
            404
        ),
    ]);

    Lakeview::videos()->get('missing-id');
})->throws(LogicException::class);

it('throws when the server returns a 422 error envelope for videos()->get()', function (): void {
    Saloon::fake([
        GetVideoRequest::class => MockResponse::make(
            ['errors' => [['status' => '422', 'detail' => 'Unprocessable Entity']]],
            422
        ),
    ]);

    Lakeview::videos()->get('vid-1');
})->throws(LogicException::class);

it('Lakeview::videos() returns a VideosResource that sends GetVideoRequest', function (): void {
    Saloon::fake([
        GetVideoRequest::class => MockResponse::make(videoEnvelope(), 200),
    ]);

    $video = Lakeview::videos()->get('vid-1');

    expect($video)->toBeInstanceOf(VideoData::class)
        ->and($video->id)->toBe('vid-1')
        ->and($video->title)->toBe('Product demo');

    Saloon::assertSent(GetVideoRequest::class);
});

it('Lakeview::videos()->renditions() sends ListVideoRenditionsRequest and returns paginated collection', function (): void {
    Saloon::fake([
        ListVideoRenditionsRequest::class => MockResponse::make([
            'data' => [renditionResource('rnd-1', 'hls', '1080p', 5_000_000)],
            'links' => ['next' => 'https://example.test/api/v1/videos/vid-1/renditions?page=2'],
        ], 200),
    ]);

    $page = Lakeview::videos()->renditions('vid-1');

    expect($page)->toBeInstanceOf(PaginatedCollection::class)
        ->and($page->items)->toHaveCount(1)
        ->and($page->nextUrl)->toBe('https://example.test/api/v1/videos/vid-1/renditions?page=2');

    Saloon::assertSent(ListVideoRenditionsRequest::class);
});
