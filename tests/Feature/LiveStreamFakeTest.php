<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\LivePlaybackData;
use Lakeview\Sdk\Data\LiveStreamData;
use Lakeview\Sdk\Data\PaginatedCollection;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Requests\LiveStreams\CreateLiveStreamRequest;
use Lakeview\Sdk\Requests\LiveStreams\CreateMeetingBridgeRequest;
use Lakeview\Sdk\Requests\LiveStreams\EndLiveStreamRequest;
use Lakeview\Sdk\Requests\LiveStreams\GetLivePlaybackRequest;
use Lakeview\Sdk\Requests\LiveStreams\GetLiveStreamRequest;
use Lakeview\Sdk\Requests\LiveStreams\GoLiveRequest;
use Lakeview\Sdk\Requests\LiveStreams\ListLiveStreamsRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

// ---------------------------------------------------------------------------
// Fixtures
// ---------------------------------------------------------------------------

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

// ---------------------------------------------------------------------------
// ListLiveStreamsRequest — paginated collection
// ---------------------------------------------------------------------------

it('flattens the live streams index into a paginated collection of flat DTOs', function (): void {
    Saloon::fake([
        ListLiveStreamsRequest::class => MockResponse::make([
            'data' => [
                liveStreamResource(['title' => 'First']),
                liveStreamResource(['title' => 'Second', 'status' => 'ended'], ['id' => 'ls-2']),
            ],
        ], 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $page = $connector->send(new ListLiveStreamsRequest)->dto();

    expect($page)->toBeInstanceOf(PaginatedCollection::class)
        ->and($page->items)->toHaveCount(2)
        ->and($page->items[0])->toBeInstanceOf(LiveStreamData::class)
        ->and($page->items[0]->title)->toBe('First')
        ->and($page->nextUrl)->toBeNull();
});

// ---------------------------------------------------------------------------
// GetLiveStreamRequest — single-resource flattening
// ---------------------------------------------------------------------------

it('flattens the JSON:API live stream envelope so consumers read flat fields', function (): void {
    Saloon::fake([
        GetLiveStreamRequest::class => MockResponse::make(liveStreamEnvelope(), 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $stream = $connector->send(new GetLiveStreamRequest('ls-1'))->dto();

    expect($stream)->toBeInstanceOf(LiveStreamData::class)
        ->and($stream->id)->toBe('ls-1')
        ->and($stream->title)->toBe('Launch keynote')
        ->and($stream->status)->toBe('live')
        ->and($stream->feederKind)->toBe('encoder')
        ->and($stream->watchUrl)->toBe('https://watch.test/ls-1')
        ->and($stream->dvrMode)->toBeTrue()
        ->and($stream->latencyTier)->toBe('normal')
        ->and($stream->feedConnected)->toBeTrue()
        ->and($stream->wentLiveAt)->toBe('2025-01-15T10:01:00Z')
        ->and($stream->videoId)->toBeNull()
        ->and($stream->bridge)->toBeNull()
        ->and($stream->ingestStreamKey)->toBeNull();
});

it('does not expose raw JSON:API envelope fields on LiveStreamData', function (): void {
    $stream = LiveStreamData::fromJsonApi(liveStreamResource());

    $keys = array_keys($stream->toArray());

    expect($keys)->not->toContain('type')
        ->and($keys)->not->toContain('attributes')
        ->and($keys)->not->toContain('data');
});

it('reads video_id and archived timestamps once a stream is archived', function (): void {
    Saloon::fake([
        GetLiveStreamRequest::class => MockResponse::make(liveStreamEnvelope([
            'status' => 'archived',
            'video_id' => 'vid-77',
            'video_url' => 'https://watch.test/vod/vid-77',
            'ended_at' => '2025-01-15T11:00:00Z',
            'archived_at' => '2025-01-15T11:05:00Z',
        ]), 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $stream = $connector->send(new GetLiveStreamRequest('ls-1'))->dto();

    expect($stream->status)->toBe('archived')
        ->and($stream->videoId)->toBe('vid-77')
        ->and($stream->videoUrl)->toBe('https://watch.test/vod/vid-77')
        ->and($stream->endedAt)->toBe('2025-01-15T11:00:00Z')
        ->and($stream->archivedAt)->toBe('2025-01-15T11:05:00Z');
});

// ---------------------------------------------------------------------------
// CreateLiveStreamRequest — reserve discloses the ingest credential
// ---------------------------------------------------------------------------

it('surfaces the one-time ingest credential on the reserve response', function (): void {
    Saloon::fake([
        CreateLiveStreamRequest::class => MockResponse::make(liveStreamEnvelope([
            'status' => 'reserved',
            'feed_connected' => false,
            'ingest' => [
                'server_url' => 'rtmps://ingest.test/app',
                'stream_key' => 'sk_live_secret',
            ],
        ]), 201),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $stream = $connector->send(new CreateLiveStreamRequest(['title' => 'Launch keynote']))->dto();

    expect($stream)->toBeInstanceOf(LiveStreamData::class)
        ->and($stream->status)->toBe('reserved')
        ->and($stream->ingestServerUrl)->toBe('rtmps://ingest.test/app')
        ->and($stream->ingestStreamKey)->toBe('sk_live_secret');
});

it('sends the reserve body and stamps an Idempotency-Key', function (): void {
    $mock = Saloon::fake([
        CreateLiveStreamRequest::class => MockResponse::make(liveStreamEnvelope(['status' => 'reserved']), 201),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $connector->send(new CreateLiveStreamRequest([
        'title' => 'Launch keynote',
        'dvr_mode' => true,
        'latency_tier' => 'normal',
    ]));

    $pending = $mock->getLastPendingRequest();

    expect($pending->body()->all())->toBe([
        'title' => 'Launch keynote',
        'dvr_mode' => true,
        'latency_tier' => 'normal',
    ])
        ->and($pending->headers()->get('Idempotency-Key'))->toBeString();
});

it('sends the meeting bridge body and stamps an Idempotency-Key', function (): void {
    $mock = Saloon::fake([
        CreateMeetingBridgeRequest::class => MockResponse::make(liveStreamEnvelope(['status' => 'reserved']), 201),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $connector->send(new CreateMeetingBridgeRequest([
        'title' => 'Standup',
        'meeting_url' => 'https://zoom.us/j/123',
        'layout' => 'gallery',
    ]));

    $pending = $mock->getLastPendingRequest();

    expect($pending->body()->all())->toBe([
        'title' => 'Standup',
        'meeting_url' => 'https://zoom.us/j/123',
        'layout' => 'gallery',
    ])
        ->and($pending->headers()->get('Idempotency-Key'))->toBeString();
});

// ---------------------------------------------------------------------------
// GoLiveRequest / EndLiveStreamRequest — synchronous transitions
// ---------------------------------------------------------------------------

it('returns the updated stream when going live', function (): void {
    Saloon::fake([
        GoLiveRequest::class => MockResponse::make(liveStreamEnvelope(['status' => 'live']), 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $stream = $connector->send(new GoLiveRequest('ls-1'))->dto();

    expect($stream)->toBeInstanceOf(LiveStreamData::class)
        ->and($stream->status)->toBe('live');
});

it('returns the updated stream when ending', function (): void {
    Saloon::fake([
        EndLiveStreamRequest::class => MockResponse::make(liveStreamEnvelope([
            'status' => 'ended',
            'ended_at' => '2025-01-15T11:00:00Z',
        ]), 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $stream = $connector->send(new EndLiveStreamRequest('ls-1'))->dto();

    expect($stream->status)->toBe('ended')
        ->and($stream->endedAt)->toBe('2025-01-15T11:00:00Z');
});

// ---------------------------------------------------------------------------
// CreateMeetingBridgeRequest — bridge sub-object projection
// ---------------------------------------------------------------------------

it('projects the bridge sub-object on a meeting bridge response', function (): void {
    Saloon::fake([
        CreateMeetingBridgeRequest::class => MockResponse::make(liveStreamEnvelope([
            'feeder_kind' => 'meeting-bridge',
            'status' => 'scheduled',
            'scheduled_start_at' => '2025-02-01T15:00:00Z',
            'bridge' => [
                'status' => 'dispatching',
                'status_label' => 'Connecting bot',
                'failure_reason' => '',
                'platform' => 'zoom',
            ],
        ]), 201),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $stream = $connector->send(new CreateMeetingBridgeRequest([
        'title' => 'Weekly sync',
        'meeting_url' => 'https://zoom.us/j/123',
        'layout' => 'speaker',
        'start' => 'scheduled',
        'scheduled_start_at' => '2025-02-01T15:00:00Z',
    ]))->dto();

    expect($stream->feederKind)->toBe('meeting-bridge')
        ->and($stream->scheduledStartAt)->toBe('2025-02-01T15:00:00Z')
        ->and($stream->bridge)->toBe([
            'status' => 'dispatching',
            'status_label' => 'Connecting bot',
            'failure_reason' => '',
            'platform' => 'zoom',
        ]);
});

// ---------------------------------------------------------------------------
// GetLivePlaybackRequest — live playback resolution
// ---------------------------------------------------------------------------

it('flattens the live playback envelope', function (): void {
    Saloon::fake([
        GetLivePlaybackRequest::class => MockResponse::make([
            'data' => [
                'id' => 'ls-1',
                'type' => 'live-playback',
                'attributes' => [
                    'playable' => true,
                    'master_url' => 'https://cdn.test/ls-1/master.m3u8',
                    'session_ref' => 'sess-abc',
                ],
            ],
        ], 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $playback = $connector->send(new GetLivePlaybackRequest('ls-1'))->dto();

    expect($playback)->toBeInstanceOf(LivePlaybackData::class)
        ->and($playback->id)->toBe('ls-1')
        ->and($playback->playable)->toBeTrue()
        ->and($playback->masterUrl)->toBe('https://cdn.test/ls-1/master.m3u8')
        ->and($playback->sessionRef)->toBe('sess-abc');
});

it('treats an unplayable live playback resource as not playable with a null master url', function (): void {
    Saloon::fake([
        GetLivePlaybackRequest::class => MockResponse::make([
            'data' => [
                'id' => 'ls-1',
                'type' => 'live-playback',
                'attributes' => [
                    'playable' => false,
                    'master_url' => null,
                    'session_ref' => null,
                ],
            ],
        ], 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $playback = $connector->send(new GetLivePlaybackRequest('ls-1'))->dto();

    expect($playback->playable)->toBeFalse()
        ->and($playback->masterUrl)->toBeNull()
        ->and($playback->sessionRef)->toBeNull();
});

// ---------------------------------------------------------------------------
// Endpoint resolution
// ---------------------------------------------------------------------------

it('resolves the correct endpoints for the live stream requests', function (): void {
    $connector = new LakeviewConnector('https://example.test/api/v1');

    expect($connector->createPendingRequest(new ListLiveStreamsRequest)->getUrl())
        ->toBe('https://example.test/api/v1/live-streams')
        ->and($connector->createPendingRequest(new GetLiveStreamRequest('ls-1'))->getUrl())
        ->toBe('https://example.test/api/v1/live-streams/ls-1')
        ->and($connector->createPendingRequest(new GoLiveRequest('ls-1'))->getUrl())
        ->toBe('https://example.test/api/v1/live-streams/ls-1/go-live')
        ->and($connector->createPendingRequest(new EndLiveStreamRequest('ls-1'))->getUrl())
        ->toBe('https://example.test/api/v1/live-streams/ls-1/end')
        ->and($connector->createPendingRequest(new CreateMeetingBridgeRequest(['title' => 't', 'meeting_url' => 'u', 'layout' => 'l', 'start' => 'now']))->getUrl())
        ->toBe('https://example.test/api/v1/live-streams/meeting')
        ->and($connector->createPendingRequest(new GetLivePlaybackRequest('ls-1'))->getUrl())
        ->toBe('https://example.test/api/v1/live-streams/ls-1/playback');
});

// ---------------------------------------------------------------------------
// LiveStreamsResource — facade entry point
// ---------------------------------------------------------------------------

it('Lakeview::liveStreams()->list() sends ListLiveStreamsRequest', function (): void {
    Saloon::fake([
        ListLiveStreamsRequest::class => MockResponse::make(['data' => [liveStreamResource()]], 200),
    ]);

    $page = Lakeview::liveStreams()->list();

    expect($page)->toBeInstanceOf(PaginatedCollection::class)
        ->and($page->items)->toHaveCount(1);

    Saloon::assertSent(ListLiveStreamsRequest::class);
});

it('Lakeview::liveStreams()->reserve() returns the credentialed stream', function (): void {
    Saloon::fake([
        CreateLiveStreamRequest::class => MockResponse::make(liveStreamEnvelope([
            'status' => 'reserved',
            'ingest' => ['server_url' => 'rtmps://ingest.test/app', 'stream_key' => 'sk_live_secret'],
        ]), 201),
    ]);

    $stream = Lakeview::liveStreams()->reserve(['title' => 'Launch keynote']);

    expect($stream)->toBeInstanceOf(LiveStreamData::class)
        ->and($stream->ingestStreamKey)->toBe('sk_live_secret');

    Saloon::assertSent(CreateLiveStreamRequest::class);
});

it('Lakeview::liveStreams()->playback() forwards the session_ref query parameter', function (): void {
    $mock = Saloon::fake([
        GetLivePlaybackRequest::class => MockResponse::make([
            'data' => ['id' => 'ls-1', 'type' => 'live-playback', 'attributes' => ['playable' => true, 'master_url' => null, 'session_ref' => 'sess-abc']],
        ], 200),
    ]);

    $playback = Lakeview::liveStreams()->playback('ls-1', 'sess-abc');

    expect($playback)->toBeInstanceOf(LivePlaybackData::class);

    expect($mock->getLastPendingRequest()->query()->get('session_ref'))->toBe('sess-abc');

    Saloon::assertSent(GetLivePlaybackRequest::class);
});

it('Lakeview::liveStreams()->goLive() and ->end() drive the synchronous transitions', function (): void {
    Saloon::fake([
        GoLiveRequest::class => MockResponse::make(liveStreamEnvelope(['status' => 'live']), 200),
        EndLiveStreamRequest::class => MockResponse::make(liveStreamEnvelope(['status' => 'ended']), 200),
    ]);

    expect(Lakeview::liveStreams()->goLive('ls-1')->status)->toBe('live')
        ->and(Lakeview::liveStreams()->end('ls-1')->status)->toBe('ended');

    Saloon::assertSent(GoLiveRequest::class);
    Saloon::assertSent(EndLiveStreamRequest::class);
});

it('throws when the server returns a 402 feature_not_on_plan error for liveStreams()->list()', function (): void {
    Saloon::fake([
        ListLiveStreamsRequest::class => MockResponse::make(
            ['errors' => [['status' => '402', 'code' => 'feature_not_on_plan', 'detail' => 'Live streaming is not on your plan']]],
            402
        ),
    ]);

    Lakeview::liveStreams()->list();
})->throws(LogicException::class);
