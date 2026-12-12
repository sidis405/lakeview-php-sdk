<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\LivePlaybackData;
use Lakeview\Sdk\Data\LiveStreamData;
use Lakeview\Sdk\Data\LiveTranscriptData;
use Lakeview\Sdk\Exceptions\ListPagingException;
use Lakeview\Sdk\Exceptions\MissingFieldException;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\LiveStreams\CreateHostPreviewGrantRequest;
use Lakeview\Sdk\Requests\LiveStreams\CreateLiveStreamRequest;
use Lakeview\Sdk\Requests\LiveStreams\CreateMeetingBridgeRequest;
use Lakeview\Sdk\Requests\LiveStreams\EndLiveStreamRequest;
use Lakeview\Sdk\Requests\LiveStreams\GetLivePlaybackRequest;
use Lakeview\Sdk\Requests\LiveStreams\GetLiveStreamRequest;
use Lakeview\Sdk\Requests\LiveStreams\GoLiveRequest;
use Lakeview\Sdk\Requests\LiveStreams\LinkLiveStreamRecordingRequest;
use Lakeview\Sdk\Requests\LiveStreams\ListLiveStreamsRequest;
use Lakeview\Sdk\Requests\LiveStreams\MarkLiveStreamNoRecordingRequest;
use Lakeview\Sdk\Requests\LiveStreams\UpdateLiveStreamScheduledStartRequest;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

it('Lakeview::liveStreams()->list() walks every page and returns one list', function (): void {
    Saloon::fake([
        ListLiveStreamsRequest::class => function (PendingRequest $request): MockResponse {
            $page = (int) $request->query()->get('page');
            $rows = $page === 1
                ? [liveStreamResource(['title' => 'First']), liveStreamResource(['title' => 'Second', 'status' => 'ended'], ['id' => 'ls-2'])]
                : [liveStreamResource(['title' => 'Third'], ['id' => 'ls-3'])];

            return MockResponse::make(listPage($rows, $page, 2, 'https://lakeview.test/api/v1/live-streams', 3), 200);
        },
    ]);

    $list = Lakeview::liveStreams()->list();

    expect(array_map(fn (LiveStreamData $stream): array => [$stream->id, $stream->title], $list))
        ->toBe([['ls-1', 'First'], ['ls-2', 'Second'], ['ls-3', 'Third']]);

    Saloon::assertSentCount(2);
});

it('Lakeview::liveStreams()->list() throws rather than stop at a page that does not say how many pages there are', function (): void {
    $page = listPage([liveStreamResource(), liveStreamResource(['title' => 'Second'], ['id' => 'ls-2'])], 1, 2, 'https://lakeview.test/api/v1/live-streams');
    unset($page['meta']['last_page']);
    Saloon::fake([ListLiveStreamsRequest::class => MockResponse::make($page, 200)]);

    expect(fn (): array => Lakeview::liveStreams()->list())
        ->toThrow(MissingFieldException::class, 'The response has no value for `last_page`, which the API always sends.');
});

it('Lakeview::liveStreams()->list() throws rather than walk on past a page with no items before the last page', function (): void {
    Saloon::fake([
        ListLiveStreamsRequest::class => function (PendingRequest $request): MockResponse {
            $rows = $request->query()->get('page') === 1
                ? [liveStreamResource(), liveStreamResource(['title' => 'Second'], ['id' => 'ls-2'])]
                : [];

            return MockResponse::make(listPage($rows, (int) $request->query()->get('page'), 1000, 'https://lakeview.test/api/v1/live-streams', 2000), 200);
        },
    ]);

    try {
        Lakeview::liveStreams()->list();
        $this->fail('Expected ListPagingException.');
    } catch (ListPagingException $exception) {
        expect($exception->getMessage())->toStartWith('Page 2 of 1000 came back with no items, so the rest of the list cannot be read.')
            ->and($exception->retryable)->toBeFalse();
    }

    Saloon::assertSentCount(2);
});

it('Lakeview::liveStreams()->list() returns an empty list when its only page has no items', function (): void {
    Saloon::fake([ListLiveStreamsRequest::class => MockResponse::make(listPage([], 1, 1, 'https://lakeview.test/api/v1/live-streams'), 200)]);

    expect(Lakeview::liveStreams()->list())->toBe([]);
});

it('flattens the JSON:API live stream envelope so consumers read flat fields', function (): void {
    Saloon::fake([
        GetLiveStreamRequest::class => MockResponse::make(liveStreamEnvelope(), 200),
    ]);

    $connector = fakeConnector();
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
        ->and($stream->viewers)->toBe(42)
        ->and($stream->wentLiveAt)->toBe('2025-01-15T10:01:00Z')
        ->and($stream->videoId)->toBeNull()
        ->and($stream->bridge)->toBeNull()
        ->and($stream->ingestStreamKey)->toBeNull();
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

    $connector = fakeConnector();
    $stream = $connector->send(new GetLiveStreamRequest('ls-1'))->dto();

    expect($stream->status)->toBe('archived')
        ->and($stream->videoId)->toBe('vid-77')
        ->and($stream->videoUrl)->toBe('https://watch.test/vod/vid-77')
        ->and($stream->endedAt)->toBe('2025-01-15T11:00:00Z')
        ->and($stream->archivedAt)->toBe('2025-01-15T11:05:00Z');
});

it('Lakeview::liveStreams()->reserve() surfaces the one-time ingest credential on the reserve response', function (): void {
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

    $stream = Lakeview::liveStreams()->reserve(['title' => 'Launch keynote']);

    expect($stream->status)->toBe('reserved')
        ->and($stream->ingestServerUrl)->toBe('rtmps://ingest.test/app')
        ->and($stream->ingestStreamKey)->toBe('sk_live_secret');

    Saloon::assertSent(CreateLiveStreamRequest::class);
});

it('sends the reserve body as the JSON payload', function (): void {
    $mock = Saloon::fake([
        CreateLiveStreamRequest::class => MockResponse::make(liveStreamEnvelope(['status' => 'reserved']), 201),
    ]);

    $connector = fakeConnector();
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
    ]);
});

it('sends the meeting bridge body as the JSON payload', function (): void {
    $mock = Saloon::fake([
        CreateMeetingBridgeRequest::class => MockResponse::make(liveStreamEnvelope(['status' => 'reserved']), 201),
    ]);

    $connector = fakeConnector();
    $connector->send(new CreateMeetingBridgeRequest([
        'title' => 'Standup',
        'meeting_url' => 'https://zoom.us/j/123',
        'layout' => 'gallery',
        'start' => 'now',
        'in_english' => true,
    ]));

    $pending = $mock->getLastPendingRequest();

    expect($pending->body()->all())->toBe([
        'title' => 'Standup',
        'meeting_url' => 'https://zoom.us/j/123',
        'layout' => 'gallery',
        'start' => 'now',
        'in_english' => true,
    ]);
});

it('Lakeview::liveStreams()->goLive() and ->end() drive the synchronous transitions', function (): void {
    Saloon::fake([
        GoLiveRequest::class => MockResponse::make(liveStreamEnvelope(['status' => 'live']), 200),
        EndLiveStreamRequest::class => MockResponse::make(liveStreamEnvelope([
            'status' => 'ended',
            'ended_at' => '2025-01-15T11:00:00Z',
        ]), 200),
    ]);

    $live = Lakeview::liveStreams()->goLive('ls-1');
    $ended = Lakeview::liveStreams()->end('ls-1');

    expect($live->status)->toBe('live')
        ->and($ended->status)->toBe('ended')
        ->and($ended->endedAt)->toBe('2025-01-15T11:00:00Z');

    Saloon::assertSent(GoLiveRequest::class);
    Saloon::assertSent(EndLiveStreamRequest::class);
});

it('projects the bridge sub-object on a meeting bridge response', function (?string $failureReason): void {
    Saloon::fake([
        CreateMeetingBridgeRequest::class => MockResponse::make(liveStreamEnvelope([
            'feeder_kind' => 'meeting-bridge',
            'status' => 'scheduled',
            'scheduled_start_at' => '2025-02-01T15:00:00Z',
            'bridge' => [
                'status' => 'dispatching',
                'status_label' => 'Connecting bot',
                'failure_reason' => $failureReason,
                'platform' => 'zoom',
                'in_english' => true,
            ],
        ]), 201),
    ]);

    $connector = fakeConnector();
    $stream = $connector->send(new CreateMeetingBridgeRequest([
        'title' => 'Weekly sync',
        'meeting_url' => 'https://zoom.us/j/123',
        'layout' => 'speaker',
        'start' => 'scheduled',
        'scheduled_start_at' => '2025-02-01T15:00:00Z',
        'in_english' => true,
    ]))->dto();

    expect($stream->feederKind)->toBe('meeting-bridge')
        ->and($stream->scheduledStartAt)->toBe('2025-02-01T15:00:00Z')
        ->and($stream->bridge?->toArray())->toBe([
            'status' => 'dispatching',
            'statusLabel' => 'Connecting bot',
            'failureReason' => $failureReason,
            'platform' => 'zoom',
            'inEnglish' => true,
        ]);
})->with([
    'no failure' => [null],
    'a failure' => ['Meeting ended before the bot joined'],
]);

it('flattens the live playback envelope', function (): void {
    Saloon::fake([
        GetLivePlaybackRequest::class => MockResponse::make(livePlaybackEnvelope(), 200),
    ]);

    $connector = fakeConnector();
    $playback = $connector->send(new GetLivePlaybackRequest('ls-1'))->dto();

    expect($playback)->toBeInstanceOf(LivePlaybackData::class)
        ->and($playback->id)->toBe('ls-1')
        ->and($playback->playable)->toBeTrue()
        ->and($playback->full)->toBeFalse()
        ->and($playback->overflow)->toBeFalse()
        ->and($playback->masterUrl)->toBe('https://play.test/live-token/hls/master.m3u8')
        ->and($playback->whepUrl)->toBe('https://relay.test/ls-1/whep?token=view')
        ->and($playback->transcript)->toBeInstanceOf(LiveTranscriptData::class)
        ->and($playback->transcript->channel)->toBe('live.ls-1.transcript')
        ->and($playback->transcript->event)->toBe('transcript.utterance')
        ->and($playback->transcript->connection->key)->toBe('reverb-public-key')
        ->and($playback->transcript->connection->host)->toBe('reverb.example.test')
        ->and($playback->transcript->connection->port)->toBe(443)
        ->and($playback->transcript->connection->scheme)->toBe('https');
});

it('reads a realtime viewer past the limit as overflow, with the HLS copy and no WHEP address', function (): void {
    Saloon::fake([
        GetLivePlaybackRequest::class => MockResponse::make(livePlaybackEnvelope(['overflow' => true, 'whep_url' => null]), 200),
    ]);

    $playback = Lakeview::liveStreams()->playback('ls-1');

    expect($playback->overflow)->toBeTrue()
        ->and($playback->playable)->toBeTrue()
        ->and($playback->whepUrl)->toBeNull();
});

it('sends hls_copy in the live playback query only for a viewer whose browser plays HLS only itself', function (bool $hlsCopy, ?string $sent): void {
    Saloon::fake([
        GetLivePlaybackRequest::class => MockResponse::make(livePlaybackEnvelope(), 200),
    ]);

    Lakeview::liveStreams()->playback('ls-1', $hlsCopy);

    Saloon::assertSent(fn (GetLivePlaybackRequest $request): bool => $request->query()->get('hls_copy') === $sent);
})->with([
    'asked for' => [true, 'true'],
    'not asked for' => [false, null],
]);

it('treats an unplayable live playback resource as not playable with null urls', function (bool $full): void {
    Saloon::fake([
        GetLivePlaybackRequest::class => MockResponse::make(unplayableLivePlaybackEnvelope($full), 200),
    ]);

    $connector = fakeConnector();
    $playback = $connector->send(new GetLivePlaybackRequest('ls-1'))->dto();

    expect($playback->playable)->toBeFalse()
        ->and($playback->full)->toBe($full)
        ->and($playback->masterUrl)->toBeNull()
        ->and($playback->whepUrl)->toBeNull()
        ->and($playback->transcript)->toBeNull();
})->with([
    'not live' => [false],
    'a realtime stream or its live box that is full' => [true],
]);

it('reads recording_pending while a relay stream is waiting for its VOD', function (): void {
    Saloon::fake([
        GetLiveStreamRequest::class => MockResponse::make(liveStreamEnvelope([
            'status' => 'ended',
            'video_id' => null,
            'recording_pending' => true,
        ]), 200),
    ]);

    $connector = fakeConnector();
    $stream = $connector->send(new GetLiveStreamRequest('ls-1'))->dto();

    expect($stream)->toBeInstanceOf(LiveStreamData::class)
        ->and($stream->recordingPending)->toBeTrue();
});

it('Lakeview::liveStreams()->hostPreviewGrant() posts for a grant and flattens it', function (): void {
    Saloon::fake([
        CreateHostPreviewGrantRequest::class => MockResponse::make([
            'data' => [
                'id' => 'ls-1',
                'type' => 'live-host-preview-grants',
                'attributes' => [
                    'grant' => 'header.claims.signature',
                    'exp' => 1768473720,
                    'pass_url' => 'https://play.test/pass',
                ],
            ],
        ], 200),
    ]);

    $grant = Lakeview::liveStreams()->hostPreviewGrant('ls-1');

    expect($grant->id)->toBe('ls-1')
        ->and($grant->grant)->toBe('header.claims.signature')
        ->and($grant->exp)->toBe(1768473720)
        ->and($grant->passUrl)->toBe('https://play.test/pass');

    Saloon::assertSent(fn ($request): bool => $request instanceof CreateHostPreviewGrantRequest
        && $request->getMethod()->value === 'POST'
        && $request->resolveEndpoint() === '/live-streams/ls-1/host-preview-grant');
});

it('sends the caller-set Idempotency-Key on a reserve, on a retry too', function (): void {
    $mock = Saloon::fake([
        MockResponse::make(['errors' => []], 503),
        MockResponse::make(liveStreamEnvelope(['status' => 'reserved']), 201),
    ]);

    $connector = fakeConnector(tries: 2, retryInterval: 0);
    $connector->send(new CreateLiveStreamRequest(['title' => 'Launch keynote'], 'broadcast-7-attempt-1'));

    $keys = array_map(
        fn (Response $response): mixed => $response->getPendingRequest()->headers()->get('Idempotency-Key'),
        $mock->getRecordedResponses(),
    );

    expect($keys)->toBe(['broadcast-7-attempt-1', 'broadcast-7-attempt-1']);
});

it('Lakeview::liveStreams()->reserve() passes a caller-set Idempotency-Key through', function (): void {
    Saloon::fake([
        CreateLiveStreamRequest::class => MockResponse::make(liveStreamEnvelope(['status' => 'reserved']), 201),
    ]);

    Lakeview::liveStreams()->reserve(['title' => 'Launch keynote'], idempotencyKey: 'key-from-caller');

    Saloon::assertSent(fn (CreateLiveStreamRequest $request): bool => $request->idempotencyKey() === 'key-from-caller');
});

it('still makes its own Idempotency-Key on a reserve when the caller sets none', function (): void {
    Saloon::fake([
        CreateLiveStreamRequest::class => MockResponse::make(liveStreamEnvelope(['status' => 'reserved']), 201),
    ]);

    Lakeview::liveStreams()->reserve(['title' => 'Launch keynote']);

    Saloon::assertSent(fn (CreateLiveStreamRequest $request): bool => preg_match(UUID_PATTERN, $request->idempotencyKey()) === 1);
});

it('Lakeview::liveStreams()->updateScheduledStart() sends the new planned start, or null to clear it', function (?string $startsAt): void {
    Saloon::fake([UpdateLiveStreamScheduledStartRequest::class => MockResponse::make(liveStreamEnvelope(['status' => 'scheduled', 'viewers' => null, 'scheduled_start_at' => $startsAt]), 200)]);

    $stream = Lakeview::liveStreams()->updateScheduledStart('ls/1', $startsAt);

    expect($stream->scheduledStartAt)->toBe($startsAt);

    Saloon::assertSent(function (UpdateLiveStreamScheduledStartRequest $request, Response $response) use ($startsAt): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::PUT
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/live-streams/ls%2F1/scheduled-start'
            && $request->body()->all() === ['scheduled_start_at' => $startsAt];
    });
})->with([
    'a new start' => ['2026-01-20T17:00:00Z'],
    'cleared' => [null],
]);

it('Lakeview::liveStreams()->updateScheduledStart() sends a new planned length with the start, and reads it back', function (): void {
    Saloon::fake([UpdateLiveStreamScheduledStartRequest::class => MockResponse::make(liveStreamEnvelope(['status' => 'scheduled', 'viewers' => null, 'scheduled_start_at' => '2026-01-20T17:00:00Z', 'planned_minutes' => 90]), 200)]);

    $stream = Lakeview::liveStreams()->updateScheduledStart('ls-1', '2026-01-20T17:00:00Z', plannedMinutes: 90);

    expect($stream->plannedMinutes)->toBe(90);

    Saloon::assertSent(fn (UpdateLiveStreamScheduledStartRequest $request): bool => $request->body()->all() === ['scheduled_start_at' => '2026-01-20T17:00:00Z', 'planned_minutes' => 90]);
});

it('Lakeview::liveStreams()->linkRecording() sets an uploaded Video as an ended stream\'s recording', function (): void {
    Saloon::fake([LinkLiveStreamRecordingRequest::class => MockResponse::make(liveStreamEnvelope(['status' => 'ended', 'viewers' => null, 'video_id' => 'vid-9', 'ended_at' => '2025-01-15T11:00:00Z']), 200)]);

    $stream = Lakeview::liveStreams()->linkRecording('ls/1', 'vid-9');

    expect($stream->videoId)->toBe('vid-9');

    Saloon::assertSent(function (LinkLiveStreamRecordingRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::PUT
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/live-streams/ls%2F1/recording'
            && $request->body()->all() === ['video_id' => 'vid-9'];
    });
});

it('Lakeview::liveStreams()->markNoRecording() says an ended stream gets no recording', function (): void {
    Saloon::fake([MarkLiveStreamNoRecordingRequest::class => MockResponse::make(liveStreamEnvelope(['status' => 'ended', 'viewers' => null, 'ended_at' => '2025-01-15T11:00:00Z']), 200)]);

    $stream = Lakeview::liveStreams()->markNoRecording('ls/1');

    expect($stream->id)->not->toBe('');

    Saloon::assertSent(function (MarkLiveStreamNoRecordingRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::POST
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/live-streams/ls%2F1/no-recording';
    });
});
