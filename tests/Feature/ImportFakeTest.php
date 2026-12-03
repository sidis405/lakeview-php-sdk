<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\ImportFailureData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\Imports\CreateImportRequest;
use Lakeview\Sdk\Requests\Imports\GetImportRequest;
use Lakeview\Sdk\Requests\Imports\RetryImportRequest;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

it('Lakeview::imports()->createFromUrl() creates an import from a URL and flattens the operation envelope into ImportData', function (): void {
    Saloon::fake([
        CreateImportRequest::class => MockResponse::make(
            importEnvelope('queued', ['total' => 1, 'landed' => 0, 'failed' => 0, 'skipped' => 0]),
            202
        ),
    ]);

    $import = Lakeview::imports()->createFromUrl('https://cdn.example.com/master.mp4');

    expect($import->id)->toBe('op-import-1')
        ->and($import->type)->toBe('import')
        ->and($import->status)->toBe('queued')
        ->and($import->rollupTotal)->toBe(1)
        ->and($import->rollupLanded)->toBe(0)
        ->and($import->rollupFailed)->toBe(0)
        ->and($import->rollupSkipped)->toBe(0)
        ->and($import->videoIds)->toBe(['vid-1', 'vid-2'])
        ->and($import->failures)->toBe([])
        ->and($import->pollAfterSeconds)->toBe(3);

    Saloon::assertSent(CreateImportRequest::class);
});

it('sends the url in the JSON body', function (): void {
    $mock = Saloon::fake([
        CreateImportRequest::class => MockResponse::make(
            importEnvelope('queued', ['total' => 1, 'landed' => 0, 'failed' => 0, 'skipped' => 0]),
            202
        ),
    ]);

    $connector = fakeConnector();
    $connector->send(new CreateImportRequest('https://cdn.example.com/master.mp4'));

    expect($mock->getLastPendingRequest()->body()->all())->toBe(['url' => 'https://cdn.example.com/master.mp4']);
});

it('Lakeview::imports()->get() fetches a single import and flattens its rollup counts', function (): void {
    Saloon::fake([
        GetImportRequest::class => MockResponse::make(
            importEnvelope('succeeded', ['total' => 6, 'landed' => 3, 'failed' => 3, 'skipped' => 0], [
                ['reason' => 'unreadable', 'count' => 1],
                ['reason' => 'too_large', 'count' => 2],
            ]),
            200
        ),
    ]);

    $import = Lakeview::imports()->get('op-import-1');

    expect($import->status)->toBe('succeeded')
        ->and($import->rollupTotal)->toBe(6)
        ->and($import->rollupLanded)->toBe(3)
        ->and($import->rollupFailed)->toBe(3)
        ->and($import->rollupSkipped)->toBe(0)
        ->and(array_map(fn (ImportFailureData $failure): array => $failure->toArray(), $import->failures))->toBe([
            ['reason' => 'unreadable', 'count' => 1],
            ['reason' => 'too_large', 'count' => 2],
        ])
        ->and($import->pollAfterSeconds)->toBe(3);

    Saloon::assertSent(GetImportRequest::class);
});

it('Lakeview::imports()->retry() posts to the Import retry endpoint and reads the Import it returns', function (): void {
    $body = importEnvelope('running', ['total' => 3, 'landed' => 2, 'failed' => 0, 'skipped' => 0]);
    expect($body)->toMatchResponseSchema('post', '/v1/imports/{import}/retry', 202);
    $mock = Saloon::fake([RetryImportRequest::class => MockResponse::make($body, 202)]);

    $import = Lakeview::imports()->retry('op-import-1');

    $sent = $mock->getLastPendingRequest();
    expect($sent->getMethod())->toBe(Method::POST)
        ->and($sent->getUrl())->toBe('https://withlakeview.com/api/v1/imports/op-import-1/retry')
        ->and($import->id)->toBe('op-import-1')
        ->and($import->status)->toBe('running')
        ->and($import->rollupLanded)->toBe(2);
});
