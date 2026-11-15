<?php

declare(strict_types=1);

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request as PsrRequest;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Events\ConnectionFailed;
use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Http\Client\Events\ResponseReceived;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Lakeview\Sdk\Http\PresignedStorage;
use Lakeview\Sdk\Http\StorageGetException;
use Lakeview\Sdk\Http\StoragePutException;
use Psr\Http\Message\RequestInterface;

const SIGNED_URL = 'https://storage.test/obj?X-Amz-Signature=deadbeef&X-Amz-Credential=key/20260101';

/**
 * Captures the Guzzle options of every storage request, which the Http fake
 * hands to stub callbacks but never records.
 *
 * @param  Closure(Request): mixed  $respond
 */
function fakeStorageCapturingOptions(Closure $respond): ArrayObject
{
    $captured = new ArrayObject;

    Http::fake(['storage.test/*' => static function (Request $request, array $options) use ($captured, $respond): mixed {
        $captured->append($options);

        return $respond($request);
    }]);

    return $captured;
}

function catchStorageFailure(Closure $transfer): StoragePutException|StorageGetException
{
    try {
        $transfer();
    } catch (StoragePutException|StorageGetException $exception) {
        return $exception;
    }

    throw new RuntimeException('Expected the storage transfer to fail.');
}

function connectFault(Request $request): never
{
    throw new ConnectException('Connection timed out', new PsrRequest($request->method(), $request->url()));
}

function tempStoragePath(): string
{
    $path = sys_get_temp_dir().'/lkv-storage-'.bin2hex(random_bytes(6));
    register_shutdown_function(static fn (): bool => @unlink($path));

    return $path;
}

it('PUTs the body with its length, binary content type, timeouts and no redirects, returning the ETag verbatim', function (): void {
    $options = fakeStorageCapturingOptions(static fn (): mixed => Http::response('', 200, ['ETag' => '"etag-xyz"']));

    $etag = PresignedStorage::put('https://storage.test/p/1', Utils::streamFor('abcd'), 4);

    expect($etag)->toBe('"etag-xyz"')
        ->and($options[0]['connect_timeout'])->toBe(10.0)
        ->and($options[0]['timeout'])->toBe(300.0)
        ->and($options[0]['allow_redirects'])->toBeFalse();

    Http::assertSent(static fn (Request $request): bool => $request->method() === 'PUT'
        && $request->header('Content-Length') === ['4']
        && $request->header('Content-Type') === ['application/octet-stream']
        && $request->body() === 'abcd');
});

it('fails a PUT whose response carries no ETag, keeping the status', function (): void {
    Http::fake(['storage.test/*' => Http::response('', 200)]);

    $caught = catchStorageFailure(static fn (): string => PresignedStorage::put('https://storage.test/p/1', Utils::streamFor('abcd'), 4));

    expect($caught)->toBeInstanceOf(StoragePutException::class)
        ->and($caught->status())->toBe(200)
        ->and($caught->getMessage())->toContain('no ETag');
});

it('classifies a failed PUT by its status', function (?int $status, bool $retryable): void {
    fakeStorageCapturingOptions(static fn (Request $request): mixed => $status === null
        ? connectFault($request)
        : Http::response('', $status));

    $caught = catchStorageFailure(static fn (): string => PresignedStorage::put('https://storage.test/p/1', Utils::streamFor('abcd'), 4));

    expect($caught)->toBeInstanceOf(StoragePutException::class)
        ->and($caught->status())->toBe($status)
        ->and($caught->isRetryable())->toBe($retryable);
})->with([
    'expired URL' => [403, false],
    'throttled' => [503, true],
    'transport fault' => [null, true],
]);

it('GETs into the destination with timeouts and no redirects, creating the parent directory', function (): void {
    $root = sys_get_temp_dir().'/lkv-get-nested-'.bin2hex(random_bytes(6));
    $path = $root.'/deep/obj.mp4';
    register_shutdown_function(static function () use ($root, $path): void {
        @unlink($path);
        @rmdir($root.'/deep');
        @rmdir($root);
    });

    $options = fakeStorageCapturingOptions(static fn (): mixed => Http::response('object-bytes', 200, ['Content-Length' => '12']));

    $bytes = PresignedStorage::get('https://storage.test/obj', $path);

    expect($bytes)->toBe(12)
        ->and(file_get_contents($path))->toBe('object-bytes')
        ->and($options[0]['connect_timeout'])->toBe(10.0)
        ->and($options[0]['timeout'])->toBe(300.0)
        ->and($options[0]['allow_redirects'])->toBeFalse()
        ->and($options[0]['sink'])->toBe($path);
});

it('classifies a failed GET by its status and leaves no partial file', function (?int $status, bool $retryable, bool $expired): void {
    $path = tempStoragePath();
    file_put_contents($path, 'partial bytes already on disk');

    fakeStorageCapturingOptions(static fn (Request $request): mixed => $status === null
        ? connectFault($request)
        : Http::response('error body', $status));

    $caught = catchStorageFailure(static fn (): int => PresignedStorage::get('https://storage.test/obj', $path));

    expect($caught)->toBeInstanceOf(StorageGetException::class)
        ->and($caught->status())->toBe($status)
        ->and($caught->isRetryable())->toBe($retryable)
        ->and($caught->isExpired())->toBe($expired)
        ->and(file_exists($path))->toBeFalse();
})->with([
    'expired URL' => [403, false, true],
    'throttled' => [503, true, false],
    'transport fault' => [null, true, false],
]);

it('fails a truncated GET as retryable and removes what was written', function (): void {
    $path = tempStoragePath();

    Http::fake(['storage.test/*' => Http::response('short', 200, ['Content-Length' => '100'])]);

    $caught = catchStorageFailure(static fn (): int => PresignedStorage::get('https://storage.test/obj', $path));

    expect($caught)->toBeInstanceOf(StorageGetException::class)
        ->and($caught->status())->toBeNull()
        ->and($caught->isRetryable())->toBeTrue()
        ->and(file_exists($path))->toBeFalse();
});

it('never leaks the presigned query into exception text or the cause chain', function (string $scenario): void {
    fakeStorageCapturingOptions(static fn (Request $request): mixed => match ($scenario) {
        'transport fault' => connectFault($request),
        'blank etag' => Http::response('', 200, ['ETag' => '']),
        default => Http::response('denied', 403),
    });

    $caught = str_starts_with($scenario, 'get')
        ? catchStorageFailure(static fn (): int => PresignedStorage::get(SIGNED_URL, tempStoragePath()))
        : catchStorageFailure(static fn (): string => PresignedStorage::put(SIGNED_URL, Utils::streamFor('abcd'), 4));

    expect($caught->getMessage())->toContain('https://storage.test/obj')
        ->and($caught->getMessage())->not->toContain('?')
        ->and($caught->getMessage())->not->toContain('X-Amz-Signature')
        ->and($caught->getPrevious())->toBeNull();
})->with(['transport fault', 'blank etag', 'denied', 'get denied']);

it('never leaks the presigned query from a GET transport fault', function (): void {
    fakeStorageCapturingOptions(static fn (Request $request): mixed => connectFault($request));

    $caught = catchStorageFailure(static fn (): int => PresignedStorage::get(SIGNED_URL, tempStoragePath()));

    expect($caught->getMessage())->not->toContain('X-Amz-Signature')
        ->and($caught->getPrevious())->toBeNull();
});

/**
 * Records every Http client event and global middleware call, which is where Telescope,
 * Nightwatch and Pulse read a request's URL.
 */
function observeHttpClient(): ArrayObject
{
    $observed = new ArrayObject;

    Event::listen(
        [RequestSending::class, ResponseReceived::class, ConnectionFailed::class],
        static fn (object $event): mixed => $observed->append($event::class),
    );
    Http::globalRequestMiddleware(static function (RequestInterface $request) use ($observed): RequestInterface {
        $observed->append('global middleware');

        return $request;
    });

    return $observed;
}

it('hides the transfer from Http event listeners and global middleware, which would record the presigned URL', function (Closure $respond, Closure $transfer): void {
    $observed = observeHttpClient();
    Http::fake(['storage.test/*' => $respond]);

    $transfer();

    expect($observed->getArrayCopy())->toBe([]);
})->with([
    'put' => [
        static fn (): mixed => Http::response('', 200, ['ETag' => '"etag"']),
        static fn (): string => PresignedStorage::put(SIGNED_URL, Utils::streamFor('abcd'), 4),
    ],
    'get' => [
        static fn (): mixed => Http::response('abcd'),
        static fn (): int => PresignedStorage::get(SIGNED_URL, tempStoragePath()),
    ],
    'put transport fault' => [
        connectFault(...),
        static fn (): Throwable => catchStorageFailure(static fn (): string => PresignedStorage::put(SIGNED_URL, Utils::streamFor('abcd'), 4)),
    ],
    'get transport fault' => [
        connectFault(...),
        static fn (): Throwable => catchStorageFailure(static fn (): int => PresignedStorage::get(SIGNED_URL, tempStoragePath())),
    ],
]);

it('gives the app its Http observers back once a transfer fails', function (): void {
    $observed = observeHttpClient();
    Http::fake(['storage.test/*' => connectFault(...), 'app.test/*' => connectFault(...)]);

    catchStorageFailure(static fn (): string => PresignedStorage::put(SIGNED_URL, Utils::streamFor('abcd'), 4));

    expect(static fn (): mixed => Http::get('https://app.test/ping'))->toThrow(ConnectionException::class)
        ->and($observed->getArrayCopy())->toBe(['global middleware', RequestSending::class, ConnectionFailed::class]);
});
