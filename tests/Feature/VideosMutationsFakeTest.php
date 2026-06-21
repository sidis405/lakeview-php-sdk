<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Data\PlaybackData;
use Lakeview\Sdk\Data\VideoData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Requests\Videos\ArchiveVideoRequest;
use Lakeview\Sdk\Requests\Videos\CreateVideoRequest;
use Lakeview\Sdk\Requests\Videos\DeleteVideoRequest;
use Lakeview\Sdk\Requests\Videos\GetVideoPlaybackRequest;
use Lakeview\Sdk\Requests\Videos\ReplaceVideoSourceRequest;
use Lakeview\Sdk\Requests\Videos\ReprocessVideoRequest;
use Lakeview\Sdk\Requests\Videos\RetryFailedVideoRequest;
use Lakeview\Sdk\Requests\Videos\UpdateVideoRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

// ---------------------------------------------------------------------------
// Fixtures
// ---------------------------------------------------------------------------

function videoResourceEnvelope(array $attrOverrides = []): array
{
    return [
        'data' => [
            'id' => 'vid-1',
            'type' => 'videos',
            'attributes' => array_merge([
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
            ], $attrOverrides),
            'meta' => ['available_actions' => ['reprocess_video', 'archive_video']],
        ],
    ];
}

function videoOperationEnvelope(string $type, string $status = 'queued', int $pollAfter = 5): array
{
    return [
        'data' => [
            'id' => 'op-1',
            'type' => 'operations',
            'attributes' => [
                'type' => $type,
                'status' => $status,
                'progress' => ['percentage' => 0, 'stages' => []],
                'result' => null,
                'error' => null,
                'poll_after_seconds' => $pollAfter,
            ],
        ],
        'meta' => ['poll_after_seconds' => $pollAfter],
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
                'playlist_url' => 'https://cdn.test/vid-1/playlist.m3u8',
                'storyboard_url' => 'https://cdn.test/vid-1/storyboard.vtt',
                'chapters_url' => 'https://cdn.test/vid-1/chapters.vtt',
                'chapters_json_url' => 'https://cdn.test/vid-1/chapters.json',
                'captions' => [['lang' => 'en', 'url' => 'https://cdn.test/vid-1/en.vtt']],
                'token' => 'signed-token-abc',
            ], $attrOverrides),
        ],
    ];
}

function fakeConnector(): LakeviewConnector
{
    return new LakeviewConnector('https://example.test/api/v1', 'tok');
}

// ---------------------------------------------------------------------------
// v1.videos.store
// ---------------------------------------------------------------------------

it('creates a Video and flattens the 201 envelope into VideoData', function (): void {
    Saloon::fake([
        CreateVideoRequest::class => MockResponse::make(videoResourceEnvelope(), 201),
    ]);

    $video = Lakeview::videos()->create([
        'title' => 'Product demo',
        'tags' => ['demo'],
    ]);

    expect($video)->toBeInstanceOf(VideoData::class)
        ->and($video->id)->toBe('vid-1')
        ->and($video->title)->toBe('Product demo')
        ->and($video->status)->toBe('ready');

    Saloon::assertSent(function (CreateVideoRequest $request): bool {
        return $request->body()->all() === ['title' => 'Product demo', 'tags' => ['demo']];
    });
});

it('resolves the create endpoint to POST /videos', function (): void {
    $pending = fakeConnector()->createPendingRequest(new CreateVideoRequest(['title' => 'x']));

    expect($pending->getUrl())->toBe('https://example.test/api/v1/videos');
});

// ---------------------------------------------------------------------------
// v1.videos.update
// ---------------------------------------------------------------------------

it('updates a Video and flattens the 200 envelope into VideoData', function (): void {
    Saloon::fake([
        UpdateVideoRequest::class => MockResponse::make(
            videoResourceEnvelope(['title' => 'Renamed demo']),
            200
        ),
    ]);

    $video = Lakeview::videos()->update('vid-1', [
        'title' => 'Renamed demo',
        'tags' => ['demo', 'updated'],
    ]);

    expect($video)->toBeInstanceOf(VideoData::class)
        ->and($video->title)->toBe('Renamed demo');

    Saloon::assertSent(function (UpdateVideoRequest $request): bool {
        return $request->body()->all() === ['title' => 'Renamed demo', 'tags' => ['demo', 'updated']];
    });
});

it('resolves the update endpoint to PUT /videos/{video}', function (): void {
    $pending = fakeConnector()->createPendingRequest(new UpdateVideoRequest('abc-123', ['title' => 'x', 'tags' => []]));

    expect($pending->getUrl())->toBe('https://example.test/api/v1/videos/abc-123');
});

// ---------------------------------------------------------------------------
// v1.videos.destroy
// ---------------------------------------------------------------------------

it('deletes a Video and returns void on a 204', function (): void {
    Saloon::fake([
        DeleteVideoRequest::class => MockResponse::make([], 204),
    ]);

    $result = Lakeview::videos()->delete('vid-1');

    expect($result)->toBeNull();

    Saloon::assertSent(function (DeleteVideoRequest $request): bool {
        return true;
    });
});

it('throws when delete fails with a 404 envelope', function (): void {
    Saloon::fake([
        DeleteVideoRequest::class => MockResponse::make(
            ['errors' => [['status' => '404', 'detail' => 'Not Found']]],
            404
        ),
    ]);

    Lakeview::videos()->delete('missing-id');
})->throws(LogicException::class);

it('resolves the delete endpoint to DELETE /videos/{video}', function (): void {
    $pending = fakeConnector()->createPendingRequest(new DeleteVideoRequest('abc-123'));

    expect($pending->getUrl())->toBe('https://example.test/api/v1/videos/abc-123');
});

// ---------------------------------------------------------------------------
// v1.videos.archive
// ---------------------------------------------------------------------------

it('archives a Video synchronously and returns the updated VideoData', function (): void {
    Saloon::fake([
        ArchiveVideoRequest::class => MockResponse::make(
            videoResourceEnvelope([
                'status' => 'archived',
                'archived_at' => '2025-02-01T12:00:00Z',
                'archived_reason' => 'manual',
            ]),
            200
        ),
    ]);

    $video = Lakeview::videos()->archive('vid-1');

    expect($video)->toBeInstanceOf(VideoData::class)
        ->and($video->status)->toBe('archived')
        ->and($video->archivedAt)->toBe('2025-02-01T12:00:00Z')
        ->and($video->archivedReason)->toBe('manual');

    Saloon::assertSent(function (ArchiveVideoRequest $request): bool {
        return true;
    });
});

it('resolves the archive endpoint to POST /videos/{video}/archive', function (): void {
    $pending = fakeConnector()->createPendingRequest(new ArchiveVideoRequest('abc-123'));

    expect($pending->getUrl())->toBe('https://example.test/api/v1/videos/abc-123/archive');
});

// ---------------------------------------------------------------------------
// v1.videos.reprocess / retryFailed / replaceSource — async Operation handles
// ---------------------------------------------------------------------------

it('reprocesses a Video and returns the initial Operation handle', function (): void {
    Saloon::fake([
        ReprocessVideoRequest::class => MockResponse::make(videoOperationEnvelope('transcode'), 202),
    ]);

    $operation = Lakeview::videos()->reprocess('vid-1');

    expect($operation)->toBeInstanceOf(OperationData::class)
        ->and($operation->id)->toBe('op-1')
        ->and($operation->type)->toBe('transcode')
        ->and($operation->status)->toBe('queued')
        ->and($operation->pollAfterSeconds)->toBe(5)
        ->and($operation->isTransient())->toBeTrue();

    Saloon::assertSent(function (ReprocessVideoRequest $request): bool {
        return true;
    });
});

it('resolves the reprocess endpoint to POST /videos/{video}/reprocess', function (): void {
    $pending = fakeConnector()->createPendingRequest(new ReprocessVideoRequest('abc-123'));

    expect($pending->getUrl())->toBe('https://example.test/api/v1/videos/abc-123/reprocess');
});

it('retries failed stages and returns the initial Operation handle', function (): void {
    Saloon::fake([
        RetryFailedVideoRequest::class => MockResponse::make(videoOperationEnvelope('transcode', 'running', 3), 202),
    ]);

    $operation = Lakeview::videos()->retryFailed('vid-1');

    expect($operation)->toBeInstanceOf(OperationData::class)
        ->and($operation->type)->toBe('transcode')
        ->and($operation->status)->toBe('running')
        ->and($operation->pollAfterSeconds)->toBe(3);

    Saloon::assertSent(function (RetryFailedVideoRequest $request): bool {
        return true;
    });
});

it('resolves the retry-failed endpoint to POST /videos/{video}/retry-failed', function (): void {
    $pending = fakeConnector()->createPendingRequest(new RetryFailedVideoRequest('abc-123'));

    expect($pending->getUrl())->toBe('https://example.test/api/v1/videos/abc-123/retry-failed');
});

it('replaces a Video source and returns the initial Operation handle', function (): void {
    Saloon::fake([
        ReplaceVideoSourceRequest::class => MockResponse::make(videoOperationEnvelope('replace_source'), 202),
    ]);

    $operation = Lakeview::videos()->replaceSource('vid-1');

    expect($operation)->toBeInstanceOf(OperationData::class)
        ->and($operation->type)->toBe('replace_source')
        ->and($operation->status)->toBe('queued');

    Saloon::assertSent(function (ReplaceVideoSourceRequest $request): bool {
        return true;
    });
});

it('resolves the replace-source endpoint to POST /videos/{video}/replace-source', function (): void {
    $pending = fakeConnector()->createPendingRequest(new ReplaceVideoSourceRequest('abc-123'));

    expect($pending->getUrl())->toBe('https://example.test/api/v1/videos/abc-123/replace-source');
});

// ---------------------------------------------------------------------------
// v1.videos.playback.show
// ---------------------------------------------------------------------------

it('fetches the playback handle and flattens it into PlaybackData', function (): void {
    Saloon::fake([
        GetVideoPlaybackRequest::class => MockResponse::make(playbackEnvelope(), 200),
    ]);

    $playback = Lakeview::videos()->playback('vid-1');

    expect($playback)->toBeInstanceOf(PlaybackData::class)
        ->and($playback->id)->toBe('vid-1')
        ->and($playback->playable)->toBeTrue()
        ->and($playback->playlistUrl)->toBe('https://cdn.test/vid-1/playlist.m3u8')
        ->and($playback->storyboardUrl)->toBe('https://cdn.test/vid-1/storyboard.vtt')
        ->and($playback->chaptersUrl)->toBe('https://cdn.test/vid-1/chapters.vtt')
        ->and($playback->chaptersJsonUrl)->toBe('https://cdn.test/vid-1/chapters.json')
        ->and($playback->captions)->toHaveCount(1)
        ->and($playback->token)->toBe('signed-token-abc');
});

it('returns null URLs when a Video is not yet playable', function (): void {
    Saloon::fake([
        GetVideoPlaybackRequest::class => MockResponse::make(playbackEnvelope([
            'playable' => false,
            'playlist_url' => null,
            'storyboard_url' => null,
            'chapters_url' => null,
            'chapters_json_url' => null,
            'captions' => [],
        ]), 200),
    ]);

    $playback = Lakeview::videos()->playback('vid-1');

    expect($playback->playable)->toBeFalse()
        ->and($playback->playlistUrl)->toBeNull()
        ->and($playback->storyboardUrl)->toBeNull()
        ->and($playback->captions)->toBe([]);
});

it('appends viewer_ref to the playback query when provided', function (): void {
    Saloon::fake([
        GetVideoPlaybackRequest::class => MockResponse::make(playbackEnvelope(), 200),
    ]);

    Lakeview::videos()->playback('vid-1', 'viewer-42');

    Saloon::assertSent(function (GetVideoPlaybackRequest $request): bool {
        return $request->query()->get('viewer_ref') === 'viewer-42';
    });
});

it('omits viewer_ref from the playback query when not provided', function (): void {
    Saloon::fake([
        GetVideoPlaybackRequest::class => MockResponse::make(playbackEnvelope(), 200),
    ]);

    Lakeview::videos()->playback('vid-1');

    Saloon::assertSent(function (GetVideoPlaybackRequest $request): bool {
        return $request->query()->get('viewer_ref') === null;
    });
});

it('resolves the playback endpoint to GET /videos/{video}/playback', function (): void {
    $pending = fakeConnector()->createPendingRequest(new GetVideoPlaybackRequest('abc-123'));

    expect($pending->getUrl())->toBe('https://example.test/api/v1/videos/abc-123/playback');
});
