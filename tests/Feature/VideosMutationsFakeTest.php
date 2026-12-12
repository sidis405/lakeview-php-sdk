<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\CostEnvelopeData;
use Lakeview\Sdk\Data\VideoData;
use Lakeview\Sdk\Enums\OperationStatus;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\Videos\ArchiveVideoRequest;
use Lakeview\Sdk\Requests\Videos\CreateVideoRequest;
use Lakeview\Sdk\Requests\Videos\DeleteVideoRequest;
use Lakeview\Sdk\Requests\Videos\GetVideoPlaybackRequest;
use Lakeview\Sdk\Requests\Videos\PreviewCaptionTranslationRequest;
use Lakeview\Sdk\Requests\Videos\PreviewReprocessVideoRequest;
use Lakeview\Sdk\Requests\Videos\PreviewRetranscribeVideoRequest;
use Lakeview\Sdk\Requests\Videos\PreviewRetryFailedVideoRequest;
use Lakeview\Sdk\Requests\Videos\PreviewTranscribeVideoAnywayRequest;
use Lakeview\Sdk\Requests\Videos\ReplaceVideoChaptersRequest;
use Lakeview\Sdk\Requests\Videos\ReplaceVideoSourceRequest;
use Lakeview\Sdk\Requests\Videos\ReprocessVideoRequest;
use Lakeview\Sdk\Requests\Videos\RequestCaptionTranslationRequest;
use Lakeview\Sdk\Requests\Videos\RetranscribeVideoRequest;
use Lakeview\Sdk\Requests\Videos\RetryFailedVideoRequest;
use Lakeview\Sdk\Requests\Videos\TranscribeVideoAnywayRequest;
use Lakeview\Sdk\Requests\Videos\UpdateVideoRequest;
use Lakeview\Sdk\Tests\Support\OpenApiSpec;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

it('creates a Video and flattens the 201 envelope into VideoData', function (): void {
    Saloon::fake([
        CreateVideoRequest::class => MockResponse::make(videoEnvelope(), 201),
    ]);

    $video = Lakeview::videos()->create([
        'title' => 'Product demo',
        'tags' => ['demo'],
    ]);

    expect($video->id)->toBe('vid-1')
        ->and($video->title)->toBe('Product demo')
        ->and($video->status)->toBe('ready');

    Saloon::assertSent(fn (CreateVideoRequest $request): bool => $request->body()->all() === ['title' => 'Product demo', 'tags' => ['demo']]);
});

it('updates a Video and flattens the 200 envelope into VideoData', function (): void {
    Saloon::fake([
        UpdateVideoRequest::class => MockResponse::make(
            videoEnvelope(['title' => 'Renamed demo']),
            200
        ),
    ]);

    $video = Lakeview::videos()->update('vid-1', [
        'title' => 'Renamed demo',
        'tags' => ['demo', 'updated'],
    ]);

    expect($video->title)->toBe('Renamed demo');

    Saloon::assertSent(fn (UpdateVideoRequest $request): bool => $request->body()->all() === ['title' => 'Renamed demo', 'tags' => ['demo', 'updated']]);
});

it('deletes a Video and returns void on a 204', function (): void {
    Saloon::fake([
        DeleteVideoRequest::class => MockResponse::make([], 204),
    ]);

    $result = Lakeview::videos()->delete('vid-1');

    expect($result)->toBeNull();

    Saloon::assertSent(DeleteVideoRequest::class);
});

it('archives a Video synchronously and returns the updated VideoData', function (): void {
    Saloon::fake([
        ArchiveVideoRequest::class => MockResponse::make(
            videoEnvelope([
                'status' => 'archived',
                'archived_at' => '2025-02-01T12:00:00Z',
                'archived_reason' => 'manual',
            ]),
            200
        ),
    ]);

    $video = Lakeview::videos()->archive('vid-1');

    expect($video->status)->toBe('archived')
        ->and($video->archivedAt)->toBe('2025-02-01T12:00:00Z')
        ->and($video->archivedReason)->toBe('manual');

    Saloon::assertSent(ArchiveVideoRequest::class);
});

it('reprocesses a Video and returns the initial Operation handle', function (): void {
    Saloon::fake([
        ReprocessVideoRequest::class => MockResponse::make(operationEnvelope('queued', pollAfter: 5, type: 'transcode'), 202),
    ]);

    $operation = Lakeview::videos()->reprocess('vid-1');

    expect($operation->id)->toBe('op-1')
        ->and($operation->type)->toBe('transcode')
        ->and($operation->status)->toBe(OperationStatus::Queued)
        ->and($operation->pollAfterSeconds)->toBe(5);

    Saloon::assertSent(ReprocessVideoRequest::class);
});

it('retries failed stages and returns the initial Operation handle', function (): void {
    Saloon::fake([
        RetryFailedVideoRequest::class => MockResponse::make(operationEnvelope('running', pollAfter: 3, type: 'transcode'), 202),
    ]);

    $operation = Lakeview::videos()->retryFailed('vid-1');

    expect($operation->type)->toBe('transcode')
        ->and($operation->status)->toBe(OperationStatus::Running)
        ->and($operation->pollAfterSeconds)->toBe(3);

    Saloon::assertSent(RetryFailedVideoRequest::class);
});

it('replaces a Video source and returns the initial Operation handle', function (): void {
    Saloon::fake([
        ReplaceVideoSourceRequest::class => MockResponse::make(operationEnvelope('queued', pollAfter: 5, type: 'replace_source'), 202),
    ]);

    $operation = Lakeview::videos()->replaceSource(
        'vid-1',
        'upl-9',
        [['part_number' => 1, 'etag' => '"a"'], ['part_number' => 2, 'etag' => '"b"']],
        ['duration_seconds' => 42],
    );

    expect($operation->type)->toBe('replace_source')
        ->and($operation->status)->toBe(OperationStatus::Queued);

    Saloon::assertSent(fn (Request $request): bool => $request instanceof ReplaceVideoSourceRequest
        && $request->body()->all() === [
            'upload_session_id' => 'upl-9',
            'parts' => [['part_number' => 1, 'etag' => '"a"'], ['part_number' => 2, 'etag' => '"b"']],
            'source_metadata' => ['duration_seconds' => 42],
        ]);
});

it('leaves source_metadata out of the replace-source body when none is given', function (): void {
    Saloon::fake([
        ReplaceVideoSourceRequest::class => MockResponse::make(operationEnvelope('queued', pollAfter: 5, type: 'replace_source'), 202),
    ]);

    Lakeview::videos()->replaceSource('vid-1', 'upl-9', [['part_number' => 1, 'etag' => '"a"']]);

    Saloon::assertSent(fn (Request $request): bool => $request->body()->all() === [
        'upload_session_id' => 'upl-9',
        'parts' => [['part_number' => 1, 'etag' => '"a"']],
    ]);
});

it('fetches the playback handle and flattens it into PlaybackData', function (): void {
    Saloon::fake([
        GetVideoPlaybackRequest::class => MockResponse::make(playbackEnvelope(), 200),
    ]);

    $playback = Lakeview::videos()->playback('vid-1');

    expect($playback->id)->toBe('vid-1')
        ->and($playback->playable)->toBeTrue()
        ->and($playback->playlistUrl)->toBe('https://play.test/signed-token-abc/published/v1/master.m3u8')
        ->and($playback->storyboardUrl)->toBe('https://play.test/signed-token-abc/published/v1/storyboard.vtt')
        ->and($playback->chaptersUrl)->toBe('https://play.test/signed-token-abc/published/v1/chapters.vtt')
        ->and($playback->chaptersJsonUrl)->toBe('https://play.test/signed-token-abc/published/v1/chapters.json')
        ->and($playback->captions)->toHaveCount(1)
        ->and($playback->captions[0]->url)->toBe('https://play.test/signed-token-abc/published/v1/captions/en.vtt')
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

it('sends viewer_ref in the playback query only when one is given', function (?string $viewerRef): void {
    Saloon::fake([
        GetVideoPlaybackRequest::class => MockResponse::make(playbackEnvelope(), 200),
    ]);

    Lakeview::videos()->playback('vid-1', $viewerRef);

    Saloon::assertSent(fn (GetVideoPlaybackRequest $request): bool => $request->query()->get('viewer_ref') === $viewerRef);
})->with([
    'given' => ['viewer-42'],
    'not given' => [null],
]);

it('requests caption translations and flattens each language into CaptionTranslationData', function (): void {
    $body = [
        'data' => [
            ['id' => 'ct-fr', 'type' => 'caption-translations', 'attributes' => ['language' => 'fr', 'status' => 'queued', 'detail' => null]],
            ['id' => 'ct-de', 'type' => 'caption-translations', 'attributes' => ['language' => 'de', 'status' => 'skipped', 'detail' => 'A German caption already exists.']],
        ],
        'meta' => [
            'cost' => [
                'meters' => [['meter' => 'translation.units', 'estimated_quantity' => 1, 'unit' => 'language']],
                'would_incur_overage' => false,
                'would_cross_budget' => false,
                'verdict' => 'allowed',
                'reason' => null,
                'estimated_cost' => null,
            ],
        ],
    ];
    expect($body)->toMatchResponseSchema('post', '/v1/videos/{video}/caption-translations', 202);
    Saloon::fake([RequestCaptionTranslationRequest::class => MockResponse::make($body, 202)]);

    $translations = Lakeview::videos()->requestCaptionTranslations('vid-1', ['fr', 'de'], audioTrackId: 'at-2');

    expect($translations)->toHaveCount(2)
        ->and($translations[0]->id)->toBe('ct-fr')
        ->and($translations[0]->language)->toBe('fr')
        ->and($translations[0]->status)->toBe('queued')
        ->and($translations[0]->detail)->toBeNull()
        ->and($translations[1]->status)->toBe('skipped')
        ->and($translations[1]->detail)->toBe('A German caption already exists.');

    Saloon::assertSent(function (RequestCaptionTranslationRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::POST
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/videos/vid-1/caption-translations'
            && $sent->body()->all() === [
                'target_languages' => ['fr', 'de'],
                'audio_track_id' => 'at-2',
                'retranslate' => false,
                'force' => false,
            ];
    });
});

it('sends probe_metadata audio track labels and languages in a body the spec accepts', function (): void {
    Saloon::fake([
        ReplaceVideoSourceRequest::class => MockResponse::make(operationEnvelope('queued', pollAfter: 5, type: 'replace_source'), 202),
    ]);

    $probe = [
        'video' => ['codec' => 'h264', 'width' => 1920, 'height' => 1080, 'frame_rate' => 25, 'rotation' => 90],
        'audio_tracks' => [
            ['key' => '0', 'codec' => 'aac', 'channels' => 2, 'sample_rate' => 48000, 'primary' => true, 'label' => 'Commentary', 'language' => 'en'],
            ['key' => '1', 'codec' => 'aac', 'channels' => 2, 'sample_rate' => 48000, 'primary' => false, 'label' => null, 'language' => null],
        ],
        'container' => 'mp4',
    ];

    Lakeview::videos()->replaceSource('vid-1', 'upl-9', [['part_number' => 1, 'etag' => '"a"']], ['probe_metadata' => $probe]);

    Saloon::assertSent(function (Request $request) use ($probe): bool {
        $body = $request->body()->all();

        expect(OpenApiSpec::validateComponent($body, 'ReplaceVideoSourceData')->isValid())
            ->toBeTrue(OpenApiSpec::explain(OpenApiSpec::validateComponent($body, 'ReplaceVideoSourceData')));

        return $body['source_metadata']['probe_metadata'] === $probe;
    });
});

it('replaces a Video\'s chapters and reads the stored list into ChaptersData', function (): void {
    $body = chaptersEnvelope();
    Saloon::fake([ReplaceVideoChaptersRequest::class => MockResponse::make($body, 200)]);

    $chapters = Lakeview::videos()->replaceChapters('vid/1', [
        ['start' => 0, 'title' => 'Welcome'],
        ['start' => 90.5, 'title' => 'Product demo', 'description' => 'Maya shows the new dashboard.'],
    ]);

    expect($chapters->id)->toBe('vid-1')
        ->and($chapters->chapters[0]->toArray())->toBe(['start' => 0.0, 'end' => 90.5, 'title' => 'Welcome', 'description' => null])
        ->and($chapters->chapters[1]->toArray())->toBe(['start' => 90.5, 'end' => 600.0, 'title' => 'Product demo', 'description' => 'Maya shows the new dashboard.']);

    Saloon::assertSent(function (ReplaceVideoChaptersRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::PUT
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/videos/vid%2F1/chapters'
            && $sent->headers()->get('Idempotency-Key') === $request->idempotencyKey()
            && $sent->body()->all() === ['chapters' => [
                ['start' => 0, 'title' => 'Welcome'],
                ['start' => 90.5, 'title' => 'Product demo', 'description' => 'Maya shows the new dashboard.'],
            ]];
    });
});

it('sends an empty chapter list to remove a Video\'s chapters', function (): void {
    Saloon::fake([ReplaceVideoChaptersRequest::class => MockResponse::make(chaptersEnvelope([]), 200)]);

    $chapters = Lakeview::videos()->replaceChapters('vid-1', []);

    expect($chapters->chapters)->toBe([]);
    Saloon::assertSent(fn (ReplaceVideoChaptersRequest $request): bool => $request->body()->all() === ['chapters' => []]);
});

it('sends a Video for transcription and returns the Video', function (string $requestClass, Closure $send, string $path): void {
    Saloon::fake([$requestClass => MockResponse::make(videoEnvelope(), 202)]);

    $video = $send('vid/1');

    expect($video->id)->toBe('vid-1');

    Saloon::assertSent(function (Request $request, Response $response) use ($requestClass, $path): bool {
        $sent = $response->getPendingRequest();

        return $request instanceof $requestClass
            && $sent->getMethod() === Method::POST
            && $sent->getUrl() === "https://withlakeview.com/api/v1/videos/vid%2F1/{$path}"
            && $sent->headers()->get('Idempotency-Key') === $request->idempotencyKey()
            && $sent->headers()->get('Prefer') === null;
    });
})->with([
    'anyway' => [TranscribeVideoAnywayRequest::class, fn (string $id): VideoData => Lakeview::videos()->transcribeAnyway($id), 'transcribe-anyway'],
    'again' => [RetranscribeVideoRequest::class, fn (string $id): VideoData => Lakeview::videos()->retranscribe($id), 'retranscribe'],
]);

it('Lakeview::videos()->retranscribe() names the spoken language when the first run heard the wrong one', function (): void {
    Saloon::fake([
        RetranscribeVideoRequest::class => MockResponse::make(videoEnvelope(), 202),
        PreviewRetranscribeVideoRequest::class => MockResponse::make(['meta' => ['dry_run' => true, 'cost' => [
            'meters' => [], 'would_incur_overage' => false, 'would_cross_budget' => false,
            'verdict' => 'allowed', 'reason' => null, 'estimated_cost' => null,
        ]]], 200),
    ]);

    Lakeview::videos()->retranscribe('vid-1', language: 'sq');
    Lakeview::videos()->previewRetranscribe('vid-1', language: 'sq');

    Saloon::assertSent(fn (RetranscribeVideoRequest $request): bool => $request->body()->all() === ['language' => 'sq']);
    Saloon::assertSent(fn (PreviewRetranscribeVideoRequest $request): bool => $request->body()->all() === ['language' => 'sq']);
});

it('previews the cost of a write as a dry run that starts nothing', function (string $requestClass, Closure $preview, string $path): void {
    $body = ['meta' => ['dry_run' => true, 'cost' => [
        'meters' => [],
        'would_incur_overage' => false,
        'would_cross_budget' => false,
        'verdict' => 'allowed',
        'reason' => null,
        'estimated_cost' => null,
    ]]];
    expect($body)->toMatchResponseSchema('post', "/v1/videos/{video}/{$path}", 200);
    Saloon::fake([$requestClass => MockResponse::make($body, 200)]);

    $cost = $preview('vid-1');

    expect($cost->verdict)->toBe('allowed')
        ->and($cost->meters)->toBe([]);

    Saloon::assertSent(function (Request $request, Response $response) use ($requestClass, $path): bool {
        $sent = $response->getPendingRequest();

        return $request instanceof $requestClass
            && $sent->getMethod() === Method::POST
            && $sent->getUrl() === "https://withlakeview.com/api/v1/videos/vid-1/{$path}"
            && $sent->headers()->get('Prefer') === 'dry-run';
    });
})->with([
    'anyway' => [PreviewTranscribeVideoAnywayRequest::class, fn (string $id): CostEnvelopeData => Lakeview::videos()->previewTranscribeAnyway($id), 'transcribe-anyway'],
    'again' => [PreviewRetranscribeVideoRequest::class, fn (string $id): CostEnvelopeData => Lakeview::videos()->previewRetranscribe($id), 'retranscribe'],
    'reprocess' => [PreviewReprocessVideoRequest::class, fn (string $id): CostEnvelopeData => Lakeview::videos()->previewReprocess($id), 'reprocess'],
    'retry failed' => [PreviewRetryFailedVideoRequest::class, fn (string $id): CostEnvelopeData => Lakeview::videos()->previewRetryFailed($id), 'retry-failed'],
    'caption translations' => [PreviewCaptionTranslationRequest::class, fn (string $id): CostEnvelopeData => Lakeview::videos()->previewRequestCaptionTranslations($id, ['fr']), 'caption-translations'],
]);

it('sends the same body for a caption translation dry run as for the real request', function (): void {
    Saloon::fake([PreviewCaptionTranslationRequest::class => MockResponse::make(['meta' => ['dry_run' => true, 'cost' => [
        'meters' => [],
        'would_incur_overage' => false,
        'would_cross_budget' => false,
        'verdict' => 'allowed',
        'reason' => null,
        'estimated_cost' => null,
    ]]], 200)]);

    Lakeview::videos()->previewRequestCaptionTranslations('vid-1', ['fr', 'pt-BR'], audioTrackId: 'trk-2', retranslate: true);

    Saloon::assertSent(fn (PreviewCaptionTranslationRequest $request): bool => $request->body()->all() === [
        'target_languages' => ['fr', 'pt-BR'],
        'audio_track_id' => 'trk-2',
        'retranslate' => true,
        'force' => false,
    ]);
});
