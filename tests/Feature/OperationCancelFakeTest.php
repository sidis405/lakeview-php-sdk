<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\Operations\CancelOperationRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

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

it('Lakeview::operations()->cancel() cancels an operation and flattens the envelope into OperationData', function (): void {
    Saloon::fake([
        CancelOperationRequest::class => MockResponse::make(cancelEnvelope('cancelled'), 200),
    ]);

    $operation = Lakeview::operations()->cancel('op-1');

    expect($operation)->toBeInstanceOf(OperationData::class)
        ->and($operation->id)->toBe('op-1')
        ->and($operation->type)->toBe('transcode')
        ->and($operation->status)->toBe('cancelled')
        ->and($operation->isTerminal())->toBeTrue()
        ->and($operation->pollAfterSeconds)->toBe(5);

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
