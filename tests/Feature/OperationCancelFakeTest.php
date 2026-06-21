<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Requests\Operations\CancelOperationRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

const CANCEL_UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';

function cancelEnvelope(string $status): array
{
    return [
        'data' => [
            'id' => 'op-1',
            'type' => 'operations',
            'attributes' => [
                'type' => 'transcode',
                'status' => $status,
                'progress' => ['percentage' => 40, 'stages' => []],
                'result' => null,
                'error' => null,
                'poll_after_seconds' => null,
            ],
        ],
        'meta' => [
            'poll_after_seconds' => 5,
        ],
    ];
}

it('cancels an operation and flattens the envelope into OperationData', function (): void {
    Saloon::fake([
        CancelOperationRequest::class => MockResponse::make(cancelEnvelope('cancelled'), 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $operation = $connector->send(new CancelOperationRequest('op-1'))->dto();

    expect($operation)->toBeInstanceOf(OperationData::class)
        ->and($operation->id)->toBe('op-1')
        ->and($operation->type)->toBe('transcode')
        ->and($operation->status)->toBe('cancelled')
        ->and($operation->isTerminal())->toBeTrue()
        ->and($operation->pollAfterSeconds)->toBe(5);
});

it('stamps an Idempotency-Key on the bodyless cancel request', function (): void {
    $mock = Saloon::fake([
        CancelOperationRequest::class => MockResponse::make(cancelEnvelope('cancelled'), 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $connector->send(new CancelOperationRequest('op-1'));

    $key = $mock->getLastPendingRequest()->headers()->get('Idempotency-Key');

    expect($key)->toBeString()->and($key)->toMatch(CANCEL_UUID_PATTERN);
});

it('resolves the cancel endpoint relative to the versioned base URL', function (): void {
    $connector = new LakeviewConnector('https://example.test/api/v1');
    $pending = $connector->createPendingRequest(new CancelOperationRequest('op-1'));

    expect($pending->getUrl())->toBe('https://example.test/api/v1/operations/op-1/cancel');
});

it('Lakeview::operations()->cancel() sends CancelOperationRequest and returns OperationData', function (): void {
    Saloon::fake([
        CancelOperationRequest::class => MockResponse::make(cancelEnvelope('running'), 200),
    ]);

    $operation = Lakeview::operations()->cancel('op-1');

    expect($operation)->toBeInstanceOf(OperationData::class)->and($operation->status)->toBe('running');

    Saloon::assertSent(CancelOperationRequest::class);
});

it('throws when cancelling an operation returns a 409 error envelope', function (): void {
    Saloon::fake([
        CancelOperationRequest::class => MockResponse::make(
            ['errors' => [['status' => '409', 'detail' => 'Conflict']]],
            409
        ),
    ]);

    Lakeview::operations()->cancel('op-terminal');
})->throws(LogicException::class);
