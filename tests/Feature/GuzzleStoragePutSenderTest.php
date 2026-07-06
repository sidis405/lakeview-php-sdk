<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\Utils;
use Lakeview\Sdk\Http\GuzzleStoragePutSender;
use Lakeview\Sdk\Http\StoragePutException;

/**
 * Build a real GuzzleStoragePutSender whose transport is a scripted MockHandler,
 * with a history middleware so the options applied to the PUT are observable.
 *
 * @param  list<Response|Throwable>  $queue  Responses/exceptions the handler returns in order.
 * @param  list<array<string, mixed>>  $history  Filled with the recorded transactions.
 */
function guzzleSenderWith(array $queue, array &$history): GuzzleStoragePutSender
{
    $stack = HandlerStack::create(new MockHandler($queue));
    $stack->push(Middleware::history($history));

    return new GuzzleStoragePutSender(
        new Client(['handler' => $stack]),
        connectTimeout: 3.0,
        transferTimeout: 7.0,
    );
}

it('returns the ETag header and applies the timeout and no-redirect options', function (): void {
    /** @var list<array<string, mixed>> $history */
    $history = [];
    $sender = guzzleSenderWith([new Response(200, ['ETag' => '"etag-xyz"'])], $history);

    $etag = $sender->upload('https://storage.test/p/1', Utils::streamFor('abcd'), 4);

    expect($etag)->toBe('"etag-xyz"');

    $options = $history[0]['options'];

    expect($options['connect_timeout'])->toBe(3.0)
        ->and($options['timeout'])->toBe(7.0)
        ->and($options['allow_redirects'])->toBeFalse();

    /** @var Request $request */
    $request = $history[0]['request'];
    expect($request->getMethod())->toBe('PUT')
        ->and($request->getHeaderLine('Content-Length'))->toBe('4');
});

it('throws when the PUT response carries a blank or missing ETag', function (): void {
    /** @var list<array<string, mixed>> $history */
    $history = [];
    $sender = guzzleSenderWith([new Response(200, [])], $history);

    expect(fn () => $sender->upload('https://storage.test/p/1', Utils::streamFor('abcd'), 4))
        ->toThrow(StoragePutException::class);
});

it('surfaces the HTTP status on a failing PUT so retry classification can see it', function (): void {
    /** @var list<array<string, mixed>> $history */
    $history = [];
    $sender = guzzleSenderWith([new Response(403, [], 'expired url')], $history);

    $caught = null;

    try {
        $sender->upload('https://storage.test/p/1', Utils::streamFor('abcd'), 4);
    } catch (StoragePutException $exception) {
        $caught = $exception;
    }

    expect($caught)->toBeInstanceOf(StoragePutException::class)
        ->and($caught->status())->toBe(403)
        ->and($caught->isRetryable())->toBeFalse();
});

it('reports a transport fault as a retryable null-status failure', function (): void {
    /** @var list<array<string, mixed>> $history */
    $history = [];
    $sender = guzzleSenderWith([
        new ConnectException('Connection timed out', new Request('PUT', 'https://storage.test/p/1')),
    ], $history);

    $caught = null;

    try {
        $sender->upload('https://storage.test/p/1', Utils::streamFor('abcd'), 4);
    } catch (StoragePutException $exception) {
        $caught = $exception;
    }

    expect($caught)->toBeInstanceOf(StoragePutException::class)
        ->and($caught->status())->toBeNull()
        ->and($caught->isRetryable())->toBeTrue();
});

it('surfaces a 5xx as a retryable failure carrying its status', function (): void {
    /** @var list<array<string, mixed>> $history */
    $history = [];
    $sender = guzzleSenderWith([new Response(503, [], 'slow down')], $history);

    $caught = null;

    try {
        $sender->upload('https://storage.test/p/1', Utils::streamFor('abcd'), 4);
    } catch (StoragePutException $exception) {
        $caught = $exception;
    }

    expect($caught)->toBeInstanceOf(StoragePutException::class)
        ->and($caught->status())->toBe(503)
        ->and($caught->isRetryable())->toBeTrue();
});

it('never leaks the presigned URL query (credentials) into exception text or the cause chain', function (): void {
    $signed = 'https://storage.test/p/1?X-Amz-Signature=deadbeef&X-Amz-Credential=key/20260101';

    foreach ([
        new Response(403, [], 'denied'),
        new Response(200, ['ETag' => '']),
    ] as $scenario) {
        /** @var list<array<string, mixed>> $history */
        $history = [];
        $sender = guzzleSenderWith([$scenario], $history);

        $caught = null;

        try {
            $sender->upload($signed, Utils::streamFor('abcd'), 4);
        } catch (StoragePutException $exception) {
            $caught = $exception;
        }

        expect($caught)->toBeInstanceOf(StoragePutException::class)
            ->and($caught->getMessage())->not->toContain('X-Amz-Signature')
            ->and($caught->getMessage())->not->toContain('X-Amz-Credential')
            ->and($caught->getMessage())->not->toContain('?')
            ->and($caught->getMessage())->toContain('https://storage.test/p/1')
            ->and($caught->getPrevious())->toBeNull();
    }
});

it('never leaks the presigned URL through a transport-fault exception or its cause chain', function (): void {
    $signed = 'https://storage.test/p/1?X-Amz-Signature=deadbeef&X-Amz-Credential=key';
    /** @var list<array<string, mixed>> $history */
    $history = [];
    $sender = guzzleSenderWith([
        new ConnectException('Connection timed out', new Request('PUT', $signed)),
    ], $history);

    $caught = null;

    try {
        $sender->upload($signed, Utils::streamFor('abcd'), 4);
    } catch (StoragePutException $exception) {
        $caught = $exception;
    }

    expect($caught)->toBeInstanceOf(StoragePutException::class)
        ->and($caught->getMessage())->not->toContain('X-Amz-Signature')
        ->and($caught->getMessage())->not->toContain('?')
        ->and($caught->getPrevious())->toBeNull();
});
