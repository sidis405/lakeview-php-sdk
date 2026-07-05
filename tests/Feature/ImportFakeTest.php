<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\ImportData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Requests\Imports\CreateImportRequest;
use Lakeview\Sdk\Requests\Imports\GetImportRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

const IMPORT_UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';

function importEnvelope(string $status, array $rollup): array
{
    return [
        'data' => [
            'id' => 'op-import-1',
            'type' => 'operations',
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

// ---------------------------------------------------------------------------
// CreateImportRequest — remote-fetch ingestion (202 Accepted)
// ---------------------------------------------------------------------------

it('Lakeview::imports()->createFromUrl() creates an import from a URL and flattens the operation envelope into ImportData', function (): void {
    Saloon::fake([
        CreateImportRequest::class => MockResponse::make(
            importEnvelope('queued', ['total' => 1, 'landed' => 0, 'failed' => 0, 'skipped' => 0]),
            202
        ),
    ]);

    $import = Lakeview::imports()->createFromUrl('https://cdn.example.com/master.mp4');

    expect($import)->toBeInstanceOf(ImportData::class)
        ->and($import->id)->toBe('op-import-1')
        ->and($import->type)->toBe('import')
        ->and($import->status)->toBe('queued')
        ->and($import->rollupTotal)->toBe(1)
        ->and($import->rollupLanded)->toBe(0)
        ->and($import->rollupFailed)->toBe(0)
        ->and($import->rollupSkipped)->toBe(0)
        ->and($import->pollAfterSeconds)->toBe(3);

    Saloon::assertSent(CreateImportRequest::class);
});

it('sends the url in the JSON body and stamps an Idempotency-Key', function (): void {
    $mock = Saloon::fake([
        CreateImportRequest::class => MockResponse::make(
            importEnvelope('queued', ['total' => 1, 'landed' => 0, 'failed' => 0, 'skipped' => 0]),
            202
        ),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $connector->send(new CreateImportRequest('https://cdn.example.com/master.mp4'));

    $pending = $mock->getLastPendingRequest();

    expect($pending->body()->all())->toBe(['url' => 'https://cdn.example.com/master.mp4'])
        ->and($pending->headers()->get('Idempotency-Key'))->toMatch(IMPORT_UUID_PATTERN);
});

// ---------------------------------------------------------------------------
// GetImportRequest — poll an in-flight import
// ---------------------------------------------------------------------------

it('Lakeview::imports()->get() fetches a single import and flattens its rollup counts', function (): void {
    Saloon::fake([
        GetImportRequest::class => MockResponse::make(
            importEnvelope('succeeded', ['total' => 3, 'landed' => 2, 'failed' => 1, 'skipped' => 0]),
            200
        ),
    ]);

    $import = Lakeview::imports()->get('op-import-1');

    expect($import)->toBeInstanceOf(ImportData::class)
        ->and($import->status)->toBe('succeeded')
        ->and($import->rollupTotal)->toBe(3)
        ->and($import->rollupLanded)->toBe(2)
        ->and($import->rollupFailed)->toBe(1)
        ->and($import->rollupSkipped)->toBe(0)
        ->and($import->pollAfterSeconds)->toBe(3);

    Saloon::assertSent(GetImportRequest::class);
});

it('throws when the server returns a 422 error envelope for imports()->createFromUrl()', function (): void {
    Saloon::fake([
        CreateImportRequest::class => MockResponse::make(
            ['errors' => [['status' => '422', 'detail' => 'Unprocessable Entity']]],
            422
        ),
    ]);

    Lakeview::imports()->createFromUrl('ftp://nope');
})->throws(LogicException::class);
