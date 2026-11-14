<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\ImportData;
use Lakeview\Sdk\Data\SearchResultData;
use Lakeview\Sdk\Data\VideoData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Requests\GetCapabilitiesRequest;
use Lakeview\Sdk\Tests\Support\OpenApiSpec;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

/**
 * The fake tests run against hand-written fixtures, which can drift from the
 * real API while every fake test stays green. These bodies are validated against
 * openapi/v1.json (synced with `composer sync-spec`) and then hydrated into the
 * DTO. The malformed cases prove the validator is strict, not vacuously green.
 */
it('accepts a canonical JSON:API video read body and hydrates VideoData from it', function (): void {
    $body = [
        'data' => [
            'id' => 'vid_9f2',
            'type' => 'videos',
            'attributes' => [
                'title' => 'Quarterly all-hands',
                'description' => null,
                'status' => 'ready',
                'orientation' => 'landscape',
                'duration' => 3600,
                'resolution_width' => 1920,
                'resolution_height' => 1080,
                'file_size' => 734003200,
                'mime_type' => 'video/mp4',
                'processing_status' => 'complete',
                'created_at' => '2026-07-01T10:00:00Z',
                'updated_at' => '2026-07-01T10:05:00Z',
            ],
        ],
    ];

    expect($body)->toMatchResponseSchema('get', '/v1/videos/{video}', 200);

    $video = VideoData::fromJsonApi($body['data']);

    expect($video->id)->toBe('vid_9f2')
        ->and($video->title)->toBe('Quarterly all-hands')
        ->and($video->status)->toBe('ready')
        ->and($video->duration)->toBe(3600)
        ->and($video->resolutionWidth)->toBe(1920);
});

it('accepts a canonical import rollup body and hydrates ImportData from it', function (): void {
    $body = [
        'data' => [
            'id' => 'op_import_42',
            'type' => 'operations',
            'attributes' => [
                'type' => 'import',
                'status' => 'running',
                'rollup' => [
                    'total' => 10,
                    'landed' => 4,
                    'failed' => 1,
                    'skipped' => 2,
                ],
            ],
        ],
        'meta' => [
            'poll_after_seconds' => 3,
        ],
    ];

    expect($body)->toMatchResponseSchema('post', '/v1/imports', 202);

    $import = ImportData::fromJsonApi($body['data'], $body['meta']);

    expect($import->id)->toBe('op_import_42')
        ->and($import->type)->toBe('import')
        ->and($import->status)->toBe('running')
        ->and($import->rollupTotal)->toBe(10)
        ->and($import->rollupLanded)->toBe(4)
        ->and($import->rollupFailed)->toBe(1)
        ->and($import->rollupSkipped)->toBe(2)
        ->and($import->pollAfterSeconds)->toBe(3);
});

it('accepts a canonical (non-JSON:API) search body and hydrates SearchResultData from it', function (): void {
    $body = [
        'data' => [
            ['video_id' => 'vid_1', 'snippet' => 'the roadmap for next quarter', 'start' => 12.5],
            ['video_id' => 'vid_2', 'snippet' => 'budget review', 'start' => 88.0],
        ],
        'count' => 2,
        'overage' => 'none',
        'index_status' => 'available',
        'request_id' => 'req_7c1',
    ];

    expect($body)->toMatchResponseSchema('get', '/v1/search', 200);

    $search = SearchResultData::fromResponse($body);

    expect($search->count)->toBe(2)
        ->and($search->items)->toHaveCount(2)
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
    $connector = new LakeviewConnector('https://example.test/api/v1', 'token', tries: 1);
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

    // Proves the JSON:API resource schema is enforced too, not just ApiError.
    $badVideo = [
        'data' => [
            'id' => 'vid_9f2',
            'attributes' => ['title' => 'No type field'],
        ],
    ];

    expect(OpenApiSpec::validateResponse($badVideo, 'get', '/v1/videos/{video}', 200)->isValid())
        ->toBeFalse('A video resource missing the required `type` member must be rejected.');
});
