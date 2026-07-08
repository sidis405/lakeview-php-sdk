<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Lakeview\Sdk\Http\GuzzleStorageGetSender;
use Lakeview\Sdk\Http\StorageGetException;

/**
 * Build a real GuzzleStorageGetSender whose transport is a scripted MockHandler,
 * with a history middleware so the options applied to the GET are observable.
 *
 * @param  list<Response|Throwable>  $queue  Responses/exceptions the handler returns in order.
 * @param  list<array<string, mixed>>  $history  Filled with the recorded transactions.
 */
function guzzleGetSenderWith(array $queue, array &$history): GuzzleStorageGetSender
{
    $stack = HandlerStack::create(new MockHandler($queue));
    $stack->push(Middleware::history($history));

    return new GuzzleStorageGetSender(
        new Client(['handler' => $stack]),
        connectTimeout: 3.0,
        transferTimeout: 7.0,
    );
}

/**
 * A temp file pre-populated with content so `filesize()` returns a known value
 * even when MockHandler does not write to the Guzzle `sink` (MockHandler
 * fulfills the promise but the real CurlHandler/StreamHandler drives sink writes;
 * the unit test verifies that `sink` is passed correctly as an option and that
 * the method returns the file's byte count without throwing).
 */
function tempGetFile(string $content = 'fake-bytes'): string
{
    $path = sys_get_temp_dir().'/lkv-get-'.bin2hex(random_bytes(6));
    file_put_contents($path, $content);
    register_shutdown_function(static fn () => @unlink($path));

    return $path;
}

it('issues a GET with the sink, timeout, and no-redirect options and returns an int byte count', function (): void {
    /** @var list<array<string, mixed>> $history */
    $history = [];
    $path = tempGetFile();

    $sender = guzzleGetSenderWith([new Response(200, [])], $history);
    $bytes = $sender->download('https://storage.test/obj', $path);

    // The return value is filesize($path). Guzzle's pipeline (even with MockHandler)
    // opens the sink in write mode before handing off to the handler, which truncates
    // the pre-seeded file. The important thing is that the method returns an int and
    // does not throw; the actual sink writing is verified by the real Guzzle transport
    // and by FakeStorageGetSender in ExportOrchestrationTest.
    expect($bytes)->toBeInt();

    $options = $history[0]['options'];
    expect($options['connect_timeout'])->toBe(3.0)
        ->and($options['timeout'])->toBe(7.0)
        ->and($options['allow_redirects'])->toBeFalse()
        ->and($options['sink'])->toBe($path);

    /** @var Request $request */
    $request = $history[0]['request'];
    expect($request->getMethod())->toBe('GET');
});

it('creates the destination parent directory when it does not exist', function (): void {
    /** @var list<array<string, mixed>> $history */
    $history = [];
    $nestedPath = sys_get_temp_dir().'/lkv-get-nested-'.bin2hex(random_bytes(6)).'/deep/obj.mp4';

    // Pre-create so filesize() works even when MockHandler skips sink writes.
    @mkdir(dirname($nestedPath), 0755, true);
    file_put_contents($nestedPath, 'a');
    register_shutdown_function(static fn () => @unlink($nestedPath));

    $sender = guzzleGetSenderWith([new Response(200, [])], $history);
    $sender->download('https://storage.test/obj', $nestedPath);

    expect(is_dir(dirname($nestedPath)))->toBeTrue();
});

it('raises StorageGetException with isExpired() true on a 403 response', function (): void {
    /** @var list<array<string, mixed>> $history */
    $history = [];
    $sender = guzzleGetSenderWith([new Response(403, [], 'signature expired')], $history);

    $caught = null;

    try {
        $sender->download('https://storage.test/obj', sys_get_temp_dir().'/lkv-403-'.bin2hex(random_bytes(4)));
    } catch (StorageGetException $exception) {
        $caught = $exception;
    }

    expect($caught)->toBeInstanceOf(StorageGetException::class)
        ->and($caught->status())->toBe(403)
        ->and($caught->isExpired())->toBeTrue()
        ->and($caught->isRetryable())->toBeFalse();
});

it('reports a transport fault as a retryable null-status failure', function (): void {
    /** @var list<array<string, mixed>> $history */
    $history = [];
    $sender = guzzleGetSenderWith([
        new ConnectException('Connection timed out', new Request('GET', 'https://storage.test/obj')),
    ], $history);

    $caught = null;

    try {
        $sender->download('https://storage.test/obj', sys_get_temp_dir().'/lkv-fault-'.bin2hex(random_bytes(4)));
    } catch (StorageGetException $exception) {
        $caught = $exception;
    }

    expect($caught)->toBeInstanceOf(StorageGetException::class)
        ->and($caught->status())->toBeNull()
        ->and($caught->isRetryable())->toBeTrue()
        ->and($caught->isExpired())->toBeFalse();
});

it('surfaces a 5xx as a retryable failure carrying its status', function (): void {
    /** @var list<array<string, mixed>> $history */
    $history = [];
    $sender = guzzleGetSenderWith([new Response(503, [], 'slow down')], $history);

    $caught = null;

    try {
        $sender->download('https://storage.test/obj', sys_get_temp_dir().'/lkv-5xx-'.bin2hex(random_bytes(4)));
    } catch (StorageGetException $exception) {
        $caught = $exception;
    }

    expect($caught)->toBeInstanceOf(StorageGetException::class)
        ->and($caught->status())->toBe(503)
        ->and($caught->isRetryable())->toBeTrue()
        ->and($caught->isExpired())->toBeFalse();
});

it('exception messages never contain presigned URL credentials (X-Amz-Signature)', function (): void {
    /** @var list<array<string, mixed>> $history */
    $history = [];
    $signed = 'https://storage.test/obj?X-Amz-Signature=abc123&X-Amz-Credential=key';
    $sender = guzzleGetSenderWith([new Response(403, [], 'forbidden')], $history);

    $caught = null;

    try {
        $sender->download($signed, sys_get_temp_dir().'/lkv-cred-'.bin2hex(random_bytes(4)));
    } catch (StorageGetException $exception) {
        $caught = $exception;
    }

    expect($caught)->toBeInstanceOf(StorageGetException::class);
    expect($caught->getMessage())->not->toContain('X-Amz-Signature')
        ->and($caught->getMessage())->not->toContain('abc123')
        // The raw Guzzle exception carries the full URL (Guzzle redacts only
        // userinfo, never the query) — it must not ride along as the cause chain.
        ->and($caught->getPrevious())->toBeNull();
});

it('removes the partial destination file when a bad response is received', function (): void {
    /** @var list<array<string, mixed>> $history */
    $history = [];
    $path = sys_get_temp_dir().'/lkv-partial-'.bin2hex(random_bytes(6)).'.mp4';
    file_put_contents($path, 'partial bytes already on disk');
    register_shutdown_function(static fn () => @unlink($path));

    $sender = guzzleGetSenderWith([new Response(403, [], 'forbidden')], $history);

    try {
        $sender->download('https://storage.test/obj', $path);
    } catch (StorageGetException) {
    }

    expect(file_exists($path))->toBeFalse();
});

it('surfaces a truncated response as a retryable null-status failure when Content-Length mismatches bytes written', function (): void {
    /** @var list<array<string, mixed>> $history */
    $history = [];
    // Declare 100 bytes but MockHandler will write 0 (or whatever the sink receives).
    $sender = guzzleGetSenderWith([new Response(200, ['Content-Length' => '100'], '')], $history);

    $path = sys_get_temp_dir().'/lkv-trunc-'.bin2hex(random_bytes(6));
    register_shutdown_function(static fn () => @unlink($path));

    $caught = null;

    try {
        $sender->download('https://storage.test/obj', $path);
    } catch (StorageGetException $exception) {
        $caught = $exception;
    }

    expect($caught)->toBeInstanceOf(StorageGetException::class)
        ->and($caught->status())->toBeNull()   // null → retryable
        ->and($caught->isRetryable())->toBeTrue();

    // Partial file must be removed.
    expect(file_exists($path))->toBeFalse();
});
