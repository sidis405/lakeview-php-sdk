<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\SearchResultData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\GetCapabilitiesRequest;
use Lakeview\Sdk\Tests\Support\OpenApiSpec;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

/**
 * The fake tests use the response builders in tests/Pest.php. A builder can stop
 * matching the real API while every fake test still passes. So each builder is checked
 * here against openapi/v1.json (refreshed with `composer sync-spec`). The malformed
 * cases show the validator really rejects bad bodies, rather than passing everything.
 */
it('builds a body the spec accepts', function (Closure $body, string $method, string $path, int $status): void {
    expect($body())->toMatchResponseSchema($method, $path, $status);
})->with([
    'capabilitiesEnvelope' => [capabilitiesEnvelope(...), 'get', '/v1/capabilities', 200],
    'uploadSessionResource' => [fn (): array => ['data' => uploadSessionResource()], 'get', '/v1/uploads/{uploadSession}', 200],
    'uploadPlanEnvelope' => [fn (): array => uploadPlanEnvelope([1, 2, 3]), 'post', '/v1/uploads', 201],
    'uploadPlanEnvelope resumed' => [fn (): array => uploadPlanEnvelope([3], [['part_number' => 1, 'etag' => 'e1'], ['part_number' => 2, 'etag' => 'e2']]), 'post', '/v1/uploads/{uploadSession}/resume', 200],
    'operationEnvelope running' => [fn (): array => operationEnvelope('running', pollAfter: 2, metaPollAfter: 2), 'get', '/v1/operations/{operation}', 200],
    'operationEnvelope failed' => [fn (): array => operationEnvelope('failed', error: ['class' => 'transient', 'reason' => 'worker lost']), 'get', '/v1/operations/{operation}', 200],
    'videoEnvelope' => [fn (): array => videoEnvelope(), 'get', '/v1/videos/{video}', 200],
    'storageEnvelope' => [fn (): array => storageEnvelope(), 'get', '/v1/team/storage', 200],
    'usageEnvelope' => [fn (): array => usageEnvelope(), 'get', '/v1/team/usage', 200],
    'tokenResource' => [fn (): array => ['data' => [tokenResource('tok-1', 'CI', ['videos:read'])]], 'get', '/v1/team/tokens', 200],
    'audioTrackEnvelope' => [fn (): array => audioTrackEnvelope(), 'patch', '/v1/audio-tracks/{audioTrack}', 200],
    'assetResource' => [fn (): array => ['data' => assetResource('ast-1', 'caption', 'en', 0)], 'get', '/v1/assets/{asset}', 200],
    'exportManifestBody' => [fn (): array => exportManifestBody([['key' => 'vid-1/source.mp4', 'url' => 'https://storage.test/a']]), 'get', '/v1/videos/{video}/export', 200],
    'createExportEnvelope' => [fn (): array => createExportEnvelope(), 'post', '/v1/exports', 202],
    'exportPollEnvelope running' => [fn (): array => exportPollEnvelope('running'), 'get', '/v1/exports/{export}', 200],
    'exportPollEnvelope succeeded' => [fn (): array => exportPollEnvelope('succeeded', exportManifestBody([['key' => 'vid-1/source.mp4', 'url' => 'https://storage.test/a']], 'library')), 'get', '/v1/exports/{export}', 200],
    'liveStreamEnvelope' => [fn (): array => liveStreamEnvelope(), 'get', '/v1/live-streams/{liveStream}', 200],
    'liveStreamEnvelope scheduled start' => [fn (): array => liveStreamEnvelope(['status' => 'scheduled', 'viewers' => null, 'scheduled_start_at' => '2026-01-20T17:00:00Z']), 'put', '/v1/live-streams/{liveStream}/scheduled-start', 200],
    'liveStreamEnvelope custom fields' => [fn (): array => liveStreamEnvelope(), 'put', '/v1/live-streams/{liveStream}/custom-fields', 200],
    'liveStreamResource list' => [fn (): array => listPage([liveStreamResource(), liveStreamResource(overrides: ['id' => 'ls-2'])], 1, 2, 'https://lakeview.test/api/v1/live-streams'), 'get', '/v1/live-streams', 200],
    'livePlaybackEnvelope' => [fn (): array => livePlaybackEnvelope(), 'get', '/v1/live-streams/{liveStream}/playback', 200],
    'unplayableLivePlaybackEnvelope full' => [fn (): array => unplayableLivePlaybackEnvelope(full: true), 'get', '/v1/live-streams/{liveStream}/playback', 200],
    'importEnvelope' => [fn (): array => importEnvelope('running', ['total' => 10, 'landed' => 4, 'failed' => 1, 'skipped' => 2]), 'post', '/v1/imports', 202],
    'renditionResource' => [fn (): array => ['data' => renditionResource('rnd-1', 'video', '1080p', 5_000_000)], 'get', '/v1/renditions/{rendition}', 200],
    'playbackEnvelope' => [fn (): array => playbackEnvelope(), 'get', '/v1/videos/{video}/playback', 200],
    'folderResource' => [fn (): array => ['data' => folderResource(), 'meta' => ['subfolders_count' => 2, 'videos_count' => 5]], 'get', '/v1/folders/{folder}', 200],
    'fieldSchemaResource' => [fn (): array => ['data' => [fieldSchemaResource()]], 'get', '/v1/field-schemas', 200],
    'restreamResource' => [fn (): array => ['data' => restreamResource()], 'patch', '/v1/live-streams/{liveStream}/restream-destinations/{restreamDestination}', 200],
    'restreamResource list' => [fn (): array => ['data' => [restreamResource('rd-1'), restreamResource('rd-2')]], 'get', '/v1/live-streams/{liveStream}/restream-destinations', 200],
    'restreamAttributes embedded' => [fn (): array => liveStreamEnvelope(['restream_destinations' => [['id' => 'rd-1', ...restreamAttributes()]]]), 'get', '/v1/live-streams/{liveStream}', 200],
    'dailyPage' => [fn (): array => dailyPage([dailyRow(), dailyRow('vid-2:2026-11-20', 'vid-2')], 'page-2'), 'get', '/v1/daily-rows', 200],
    'liveRowPage' => [fn (): array => liveRowPage([liveRow(), liveRow('live-2:2026-11-20', 'live-2', null, ended: false)], 'page-2'), 'get', '/v1/live-rows', 200],
    'viewerRowPage' => [fn (): array => viewerRowPage([viewerRow(), viewerRow('row-2', 'member-2', 0, 42, null)], 'page-2'), 'get', '/v1/videos/{video}/viewers', 200],
    'videoTotalsEnvelope' => [videoTotalsEnvelope(...), 'get', '/v1/videos/{video}/totals', 200],
    'chaptersEnvelope' => [fn (): array => chaptersEnvelope(), 'put', '/v1/videos/{video}/chapters', 200],
    'videoEnvelope transcribe anyway' => [fn (): array => videoEnvelope(), 'post', '/v1/videos/{video}/transcribe-anyway', 202],
    'videoEnvelope retranscribe' => [fn (): array => videoEnvelope(), 'post', '/v1/videos/{video}/retranscribe', 202],
    'tagsEnvelope' => [tagsEnvelope(...), 'get', '/v1/tags', 200],
    'videoListPage' => [fn (): array => videoListPage([videoEnvelope()['data']], 1, 2), 'get', '/v1/videos', 200],
    'watchLinkResource' => [fn (): array => ['data' => [watchLinkResource()]], 'get', '/v1/videos/{video}/watch-links', 200],
    'watchLinkResource created' => [fn (): array => ['data' => watchLinkResource('wl-1', 'https://withlakeview.com/w/abc')], 'post', '/v1/videos/{video}/watch-links', 201],
    'publicLinkResource' => [fn (): array => ['data' => publicLinkResource()], 'get', '/v1/videos/{video}/public-link', 200],
    'publicLinkResource turned on' => [fn (): array => ['data' => publicLinkResource()], 'put', '/v1/videos/{video}/public-link', 200],
    'folderShareLinkResource' => [fn (): array => ['data' => [folderShareLinkResource()]], 'get', '/v1/folders/{folder}/share-links', 200],
    'folderShareLinkResource created' => [fn (): array => ['data' => folderShareLinkResource('fsl-1', 'https://withlakeview.com/f/abc')], 'post', '/v1/folders/{folder}/share-links', 201],
    'folderListPage' => [fn (): array => folderListPage([folderResource(), folderResource('8', 'reports', 7)], 2, 3), 'get', '/v1/folders', 200],
    'webhookEndpointResource' => [fn (): array => ['data' => webhookEndpointResource()], 'get', '/v1/webhook-endpoints/{webhookEndpoint}', 200],
    'webhookDeadLetterResource' => [fn (): array => listPage([webhookDeadLetterResource()], 1, 1, 'https://lakeview.test/api/v1/team/webhook/dead-letters'), 'get', '/v1/team/webhook/dead-letters', 200],
    'webhookDeliveryAttemptResource' => [fn (): array => listPage([webhookDeliveryAttemptResource('att-1')], 1, 1, 'https://lakeview.test/api/v1/team/webhook/delivery-attempts'), 'get', '/v1/team/webhook/delivery-attempts', 200],
]);

it('accepts a canonical (non-JSON:API) search body and hydrates SearchResultData from it', function (): void {
    $body = [
        'data' => [
            searchMoment('vid_1', 'the roadmap for next quarter', 12.5),
            searchMoment('vid_2', 'budget review', 88.25),
        ],
        'count' => 2,
        'overage' => false,
        'index_status' => 'available',
        'request_id' => 'req_7c1',
    ];

    expect($body)->toMatchResponseSchema('get', '/v1/search', 200);

    $search = SearchResultData::fromResponse($body);

    expect($search->count)->toBe(2)
        ->and($search->items)->toHaveCount(2)
        ->and($search->overage)->toBeFalse()
        ->and($search->indexStatus)->toBe('available')
        ->and($search->requestId)->toBe('req_7c1')
        ->and($search->isIndexAvailable())->toBeTrue();
});

it('accepts a canonical ApiError envelope and maps it to a typed SDK exception', function (): void {
    $body = [
        'errors' => [[
            'status' => '404',
            'code' => 'resource_not_found',
            'title' => 'Video not found.',
            'detail' => 'No video matches vid_missing.',
            'meta' => [
                'retryable' => false,
                'remediation' => 'Confirm the video id and retry.',
                'category' => 'invalid_request',
            ],
            'links' => ['about' => 'https://withlakeview.com/docs#error-resource_not_found'],
        ]],
    ];

    $result = OpenApiSpec::validateComponent($body, 'ApiError');

    expect($result->isValid())->toBeTrue(OpenApiSpec::explain($result));

    Saloon::fake([
        GetCapabilitiesRequest::class => MockResponse::make($body, 404),
    ]);
    $connector = fakeConnector(tries: 1);
    $exception = $connector->send(new GetCapabilitiesRequest)->toException();

    expect($exception)->toBeInstanceOf(LakeviewRequestException::class)
        ->and($exception->errorCode)->toBe('resource_not_found')
        ->and($exception->category)->toBe('invalid_request')
        ->and($exception->retryable)->toBeFalse();
});

it('rejects a malformed error body, proving the validator is strict, not vacuous', function (): void {
    $missingCode = [
        'errors' => [[
            'status' => '404',
            'title' => 'Video not found.',
            'meta' => [
                'retryable' => false,
                'remediation' => 'Confirm the video id and retry.',
                'category' => 'invalid_request',
            ],
        ]],
    ];

    expect(OpenApiSpec::validateComponent($missingCode, 'ApiError')->isValid())
        ->toBeFalse('ApiError with no `code` must be rejected by the frozen schema.');

    $wrongType = [
        'errors' => [[
            'status' => '404',
            'code' => 'resource_not_found',
            'title' => 'Video not found.',
            'meta' => [
                'retryable' => 'nope',
                'remediation' => 'Confirm the video id and retry.',
                'category' => 'invalid_request',
            ],
        ]],
    ];

    expect(OpenApiSpec::validateComponent($wrongType, 'ApiError')->isValid())
        ->toBeFalse('ApiError with a non-boolean `meta.retryable` must be rejected.');

    // Shows the JSON:API resource schema is checked too, not just ApiError.
    $badVideo = [
        'data' => [
            'id' => 'vid_9f2',
            'attributes' => ['title' => 'No type field'],
        ],
    ];

    expect(OpenApiSpec::validateResponse($badVideo, 'get', '/v1/videos/{video}', 200)->isValid())
        ->toBeFalse('A video resource missing the required `type` member must be rejected.');
});
