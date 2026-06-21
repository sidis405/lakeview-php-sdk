<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Exceptions\OperationFailedException;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Operations\Operation;
use Lakeview\Sdk\Requests\Operations\GetOperationRequest;
use Lakeview\Sdk\Resources\OperationsResource;
use Lakeview\Sdk\Retry\RecordingSleeper;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

// ---------------------------------------------------------------------------
// Fixtures
// ---------------------------------------------------------------------------

/**
 * A single `operations` JSON:API document. `pollAfter` lands on the attribute
 * (the authoritative hint); pass `metaPollAfter` to also seed the document meta
 * fallback. `result` and `error` mirror the wire contract's optional payloads.
 *
 * @param  array<string, mixed>|null  $result
 * @param  array{class?: string|null, reason?: string|null}|null  $error
 */
function operationEnvelope(
    string $status,
    ?int $pollAfter = null,
    ?array $result = null,
    ?array $error = null,
    string $id = 'op-1',
    string $type = 'media.transcode',
    ?int $metaPollAfter = null,
): array {
    $envelope = [
        'data' => [
            'id' => $id,
            'type' => 'operations',
            'attributes' => [
                'type' => $type,
                'status' => $status,
                'progress' => [
                    'percentage' => 0,
                    'stages' => [],
                ],
                'result' => $result,
                'error' => $error,
                'poll_after_seconds' => $pollAfter,
            ],
        ],
    ];

    if ($metaPollAfter !== null) {
        $envelope['meta'] = ['poll_after_seconds' => $metaPollAfter];
    }

    return $envelope;
}

function operationConnector(): LakeviewConnector
{
    return new LakeviewConnector('https://example.test/api/v1', 'tok');
}

// ---------------------------------------------------------------------------
// wait() — happy path with transition over several polls
// ---------------------------------------------------------------------------

it('polls until terminal, sleeping each poll_after_seconds, then returns the success result', function (): void {
    Saloon::fake([
        MockResponse::make(operationEnvelope('queued', pollAfter: 1), 200),
        MockResponse::make(operationEnvelope('running', pollAfter: 2), 200),
        MockResponse::make(operationEnvelope('succeeded', result: [
            'partial' => false,
            'renditions' => 3,
            'assets' => 2,
        ]), 200),
    ]);

    $sleeper = new RecordingSleeper;
    $operation = new Operation(operationConnector(), 'op-1', $sleeper);

    $result = $operation->wait();

    // It waited the server's per-poll hint, in order, and never slept after the
    // terminal poll.
    expect($sleeper->sleeps)->toBe([1, 2]);

    expect($result)->toBeInstanceOf(OperationData::class)
        ->and($result->status)->toBe('succeeded')
        ->and($result->isSuccessful())->toBeTrue()
        ->and($result->result)->toBe([
            'partial' => false,
            'renditions' => 3,
            'assets' => 2,
        ]);

    Saloon::assertSentCount(3);
});

// ---------------------------------------------------------------------------
// wait() — terminal failure raises
// ---------------------------------------------------------------------------

it('raises the terminal error when the Operation fails', function (): void {
    Saloon::fake([
        MockResponse::make(operationEnvelope('running', pollAfter: 1), 200),
        MockResponse::make(operationEnvelope('failed', error: [
            'class' => 'App\\Exceptions\\TranscodeFailed',
            'reason' => 'source codec unsupported',
        ]), 200),
    ]);

    $sleeper = new RecordingSleeper;
    $operation = new Operation(operationConnector(), 'op-1', $sleeper);

    try {
        $operation->wait();
        $this->fail('Expected OperationFailedException to be raised.');
    } catch (OperationFailedException $exception) {
        expect($exception->status)->toBe('failed')
            ->and($exception->operationId)->toBe('op-1')
            ->and($exception->operationType)->toBe('media.transcode')
            ->and($exception->errorClass)->toBe('App\\Exceptions\\TranscodeFailed')
            ->and($exception->errorReason)->toBe('source codec unsupported');
    }

    // It slept the one non-terminal poll's hint, then stopped at the failure.
    expect($sleeper->sleeps)->toBe([1]);
});

it('raises when the Operation is cancelled', function (): void {
    Saloon::fake([
        MockResponse::make(operationEnvelope('cancelled'), 200),
    ]);

    $sleeper = new RecordingSleeper;
    $operation = new Operation(operationConnector(), 'op-1', $sleeper);

    try {
        $operation->wait();
        $this->fail('Expected OperationFailedException to be raised.');
    } catch (OperationFailedException $exception) {
        expect($exception->status)->toBe('cancelled');
    }

    // Terminal on the first poll, so it never slept.
    expect($sleeper->sleeps)->toBe([]);
});

// ---------------------------------------------------------------------------
// Polling pace — meta fallback, default, and clamp
// ---------------------------------------------------------------------------

it('falls back to meta.poll_after_seconds when the attribute hint is null', function (): void {
    Saloon::fake([
        MockResponse::make(operationEnvelope('running', pollAfter: null, metaPollAfter: 5), 200),
        MockResponse::make(operationEnvelope('succeeded'), 200),
    ]);

    $sleeper = new RecordingSleeper;
    (new Operation(operationConnector(), 'op-1', $sleeper))->wait();

    expect($sleeper->sleeps)->toBe([5]);
});

it('uses a small default wait when the server supplies no poll_after_seconds', function (): void {
    Saloon::fake([
        MockResponse::make(operationEnvelope('running', pollAfter: null), 200),
        MockResponse::make(operationEnvelope('succeeded'), 200),
    ]);

    $sleeper = new RecordingSleeper;
    (new Operation(operationConnector(), 'op-1', $sleeper))->wait();

    expect($sleeper->sleeps)->toBe([2]);
});

it('clamps a hostile poll_after_seconds to the 300s ceiling', function (): void {
    Saloon::fake([
        MockResponse::make(operationEnvelope('running', pollAfter: 86_400), 200),
        MockResponse::make(operationEnvelope('succeeded'), 200),
    ]);

    $sleeper = new RecordingSleeper;
    (new Operation(operationConnector(), 'op-1', $sleeper))->wait();

    expect($sleeper->sleeps)->toBe([300]);
});

// ---------------------------------------------------------------------------
// OperationData — projection and helpers
// ---------------------------------------------------------------------------

it('flattens the operations envelope and prefers the attribute poll hint over meta', function (): void {
    $data = OperationData::fromJsonApi(
        data: operationEnvelope('running', pollAfter: 3, metaPollAfter: 9)['data'],
        documentMeta: ['poll_after_seconds' => 9],
    );

    expect($data->id)->toBe('op-1')
        ->and($data->type)->toBe('media.transcode')
        ->and($data->status)->toBe('running')
        ->and($data->pollAfterSeconds)->toBe(3)
        ->and($data->isTerminal())->toBeFalse()
        ->and($data->isSuccessful())->toBeFalse();
});

it('marks succeeded, failed, and cancelled as terminal but queued and running as not', function (): void {
    $terminal = fn (string $status): bool => OperationData::fromJsonApi(
        operationEnvelope($status)['data'],
    )->isTerminal();

    expect($terminal('succeeded'))->toBeTrue()
        ->and($terminal('failed'))->toBeTrue()
        ->and($terminal('cancelled'))->toBeTrue()
        ->and($terminal('queued'))->toBeFalse()
        ->and($terminal('running'))->toBeFalse();
});

// ---------------------------------------------------------------------------
// Handle construction and resource entry point
// ---------------------------------------------------------------------------

it('builds a handle from an async mutation snapshot ready to wait', function (): void {
    Saloon::fake([
        MockResponse::make(operationEnvelope('succeeded'), 200),
    ]);

    $snapshot = OperationData::fromJsonApi(operationEnvelope('queued', id: 'op-7')['data']);
    $handle = Operation::fromData(operationConnector(), $snapshot, new RecordingSleeper);

    expect($handle->id)->toBe('op-7')
        ->and($handle->latest())->toBe($snapshot);

    expect($handle->wait()->status)->toBe('succeeded');
});

it('resolves the correct endpoint for GetOperationRequest', function (): void {
    $connector = new LakeviewConnector('https://example.test/api/v1');
    $pending = $connector->createPendingRequest(new GetOperationRequest('op-abc'));

    expect($pending->getUrl())->toBe('https://example.test/api/v1/operations/op-abc');
});

it('Lakeview::operations() returns a resource that waits an Operation to a terminal status', function (): void {
    Saloon::fake([
        MockResponse::make(operationEnvelope('succeeded', result: ['renditions' => 1]), 200),
    ]);

    expect(Lakeview::operations())->toBeInstanceOf(OperationsResource::class);

    $result = Lakeview::operations()->wait('op-1');

    expect($result)->toBeInstanceOf(OperationData::class)
        ->and($result->status)->toBe('succeeded')
        ->and($result->result)->toBe(['renditions' => 1]);

    Saloon::assertSent(GetOperationRequest::class);
});
