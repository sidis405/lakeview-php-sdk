<?php

declare(strict_types=1);

use Lakeview\Sdk\Enums\OperationStatus;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\Operations\CancelOperationRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

it('Lakeview::operations()->cancel() cancels an operation and flattens the envelope into OperationData', function (): void {
    Saloon::fake([
        CancelOperationRequest::class => MockResponse::make(operationEnvelope('cancelled', type: 'transcode', metaPollAfter: 5), 200),
    ]);

    $operation = Lakeview::operations()->cancel('op-1');

    expect($operation->id)->toBe('op-1')
        ->and($operation->type)->toBe('transcode')
        ->and($operation->status)->toBe(OperationStatus::Cancelled)
        ->and($operation->isTerminal())->toBeTrue()
        ->and($operation->pollAfterSeconds)->toBe(5);

    Saloon::assertSent(CancelOperationRequest::class);
});
