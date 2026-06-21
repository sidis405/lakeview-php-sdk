<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Exceptions\OperationFailedException;
use Lakeview\Sdk\Exceptions\OperationTimedOutException;
use Lakeview\Sdk\Exceptions\UnexpectedOperationStatusException;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Operations\Operation;
use Lakeview\Sdk\Requests\Operations\GetOperationRequest;
use Lakeview\Sdk\Resources\OperationsResource;
use Lakeview\Sdk\Retry\RealSleeper;
use Lakeview\Sdk\Retry\RecordingSleeper;
use Lakeview\Sdk\Retry\Sleeper;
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

it('floors a non-positive poll_after_seconds to the default instead of busy-looping', function (): void {
    Saloon::fake([
        MockResponse::make(operationEnvelope('queued', pollAfter: 0), 200),
        MockResponse::make(operationEnvelope('running', pollAfter: -5), 200),
        MockResponse::make(operationEnvelope('succeeded'), 200),
    ]);

    $sleeper = new RecordingSleeper;
    (new Operation(operationConnector(), 'op-1', $sleeper))->wait();

    // A zero or negative hint would otherwise sleep(0) and fire back-to-back
    // polls; both floor to the default wait.
    expect($sleeper->sleeps)->toBe([2, 2]);
});

// ---------------------------------------------------------------------------
// wait() — exhaustion against a stuck server
// ---------------------------------------------------------------------------

it('raises a distinct timeout exception when the Operation never reaches a terminal status', function (): void {
    Saloon::fake([
        MockResponse::make(operationEnvelope('running', pollAfter: 1), 200),
        MockResponse::make(operationEnvelope('running', pollAfter: 1), 200),
        MockResponse::make(operationEnvelope('running', pollAfter: 1), 200),
    ]);

    $sleeper = new RecordingSleeper;
    $operation = new Operation(operationConnector(), 'op-1', $sleeper);

    try {
        $operation->wait(maxPolls: 3);
        $this->fail('Expected OperationTimedOutException to be raised.');
    } catch (OperationTimedOutException $exception) {
        expect($exception->operationId)->toBe('op-1')
            ->and($exception->lastStatus)->toBe('running')
            ->and($exception->maxPolls)->toBe(3);
    }

    // The timeout is type-distinct from a genuine failure.
    expect($exception)->not->toBeInstanceOf(OperationFailedException::class);

    // It polled the full budget but did not sleep after the final poll: one fewer
    // sleep than polls.
    Saloon::assertSentCount(3);
    expect($sleeper->sleeps)->toBe([1, 1]);
});

// ---------------------------------------------------------------------------
// wait() — fail fast on an unknown / empty status
// ---------------------------------------------------------------------------

it('raises immediately on an empty or malformed 200 body without draining the poll budget', function (): void {
    Saloon::fake([
        MockResponse::make([], 200),
        MockResponse::make(operationEnvelope('succeeded'), 200),
    ]);

    $sleeper = new RecordingSleeper;
    $operation = new Operation(operationConnector(), 'op-1', $sleeper);

    try {
        $operation->wait(maxPolls: 600);
        $this->fail('Expected UnexpectedOperationStatusException to be raised.');
    } catch (UnexpectedOperationStatusException $exception) {
        expect($exception->status)->toBe('');
    }

    // It failed on the first poll, never sleeping toward the budget.
    Saloon::assertSentCount(1);
    expect($sleeper->sleeps)->toBe([]);
});

// ---------------------------------------------------------------------------
// wait() — guards
// ---------------------------------------------------------------------------

it('rejects a non-positive maxPolls before sending any request', function (): void {
    Saloon::fake([
        MockResponse::make(operationEnvelope('succeeded'), 200),
    ]);

    $operation = new Operation(operationConnector(), 'op-1', new RecordingSleeper);

    expect(fn (): OperationData => $operation->wait(maxPolls: 0))
        ->toThrow(InvalidArgumentException::class);

    Saloon::assertSentCount(0);
});

it('resolves an already-terminal handle without an opening network poll', function (): void {
    Saloon::fake([
        MockResponse::make(operationEnvelope('succeeded'), 200),
    ]);

    $snapshot = OperationData::fromJsonApi(operationEnvelope('succeeded', result: ['renditions' => 1])['data']);
    $handle = Operation::fromData(operationConnector(), $snapshot, new RecordingSleeper);

    $result = $handle->wait();

    expect($result)->toBe($snapshot)
        ->and($result->result)->toBe(['renditions' => 1]);

    // The terminal snapshot resolved from memory, so nothing was polled.
    Saloon::assertSentCount(0);
});

it('raises from an already-terminal failed handle without an opening network poll', function (): void {
    Saloon::fake([
        MockResponse::make(operationEnvelope('succeeded'), 200),
    ]);

    $snapshot = OperationData::fromJsonApi(operationEnvelope('failed', error: [
        'class' => 'App\\Exceptions\\TranscodeFailed',
        'reason' => 'source codec unsupported',
    ])['data']);
    $handle = Operation::fromData(operationConnector(), $snapshot, new RecordingSleeper);

    expect(fn (): OperationData => $handle->wait())
        ->toThrow(OperationFailedException::class);

    Saloon::assertSentCount(0);
});

// ---------------------------------------------------------------------------
// RealSleeper — real construction smoke test
// ---------------------------------------------------------------------------

it('constructs a real RealSleeper and treats a non-positive duration as a no-op', function (): void {
    $sleeper = new RealSleeper;

    expect($sleeper)->toBeInstanceOf(Sleeper::class);

    // A zero duration must return without pausing, which is what the poll loop
    // relies on; exercising the real class guards against a mock hiding a missing
    // dependency.
    expect($sleeper->sleep(0))->toBeNull();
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
