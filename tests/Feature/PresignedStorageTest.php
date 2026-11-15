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

/** A path in a fresh directory of its own, so a test can see every file a transfer leaves there. */
function tempStoragePath(): string
{
    $dir = sys_get_temp_dir().'/lkv-storage-'.bin2hex(random_bytes(6));
    mkdir($dir);
    register_shutdown_function(static function () use ($dir): void {
        array_map(unlink(...), glob($dir.'/{,.}[!.]*', GLOB_BRACE) ?: []);
        @rmdir($dir);
    });

    return $dir.'/obj';
}

/** @return list<string> */
function filesBeside(string $path): array
{
    return array_values(array_diff(scandir(dirname($path)) ?: [], ['.', '..']));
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
        ->and(dirname((string) $options[0]['sink']))->toBe(realpath(dirname($path)))
        ->and(basename((string) $options[0]['sink']))->toStartWith('.lkv-')
        ->and(filesBeside($path))->toBe(['obj.mp4']);
});

it('gives the download the mode a plain write would have, not the 0600 of its temp file', function (): void {
    $path = tempStoragePath();
    $previousUmask = umask(0022);

    try {
        Http::fake(['storage.test/*' => Http::response('object-bytes', 200)]);

        PresignedStorage::get('https://storage.test/obj', $path);
    } finally {
        umask($previousUmask);
    }

    expect(fileperms($path) & 0777)->toBe(0644);
});

it('fails before any request when the destination directory cannot hold a temp file', function (): void {
    $path = tempStoragePath();
    chmod(dirname($path), 0555);

    try {
        Http::fake(['storage.test/*' => Http::response('object-bytes', 200)]);

        expect(fn (): int => PresignedStorage::get('https://storage.test/obj', $path))
            ->toThrow(RuntimeException::class, 'Could not create a temp file in');
    } finally {
        chmod(dirname($path), 0755);
    }

    Http::assertNothingSent();
});

it('fails a download whose destination is a directory, leaving no temp file', function (): void {
    $path = tempStoragePath();
    mkdir($path);
    register_shutdown_function(static fn (): bool => @rmdir($path));

    Http::fake(['storage.test/*' => Http::response('object-bytes', 200)]);

    expect(fn (): int => PresignedStorage::get('https://storage.test/obj', $path))
        ->toThrow(RuntimeException::class, 'Could not move the download into')
        ->and(filesBeside($path))->toBe(['obj']);
});

it('classifies a failed GET by its status and keeps the previous file', function (?int $status, bool $retryable, bool $expired): void {
    $path = tempStoragePath();
    file_put_contents($path, 'previous complete file');

    fakeStorageCapturingOptions(static fn (Request $request): mixed => $status === null
        ? connectFault($request)
        : Http::response('error body', $status));

    $caught = catchStorageFailure(static fn (): int => PresignedStorage::get('https://storage.test/obj', $path));

    expect($caught)->toBeInstanceOf(StorageGetException::class)
        ->and($caught->status())->toBe($status)
        ->and($caught->isRetryable())->toBe($retryable)
        ->and($caught->isExpired())->toBe($expired)
        ->and(file_get_contents($path))->toBe('previous complete file')
        ->and(filesBeside($path))->toBe(['obj']);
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
        ->and(filesBeside($path))->toBe([]);
});

it('replaces a symlink at the destination instead of writing through it', function (): void {
    $outside = tempStoragePath();
    file_put_contents($outside, 'outside file');
    $path = tempStoragePath();
    symlink($outside, $path);

    Http::fake(['storage.test/*' => Http::response('object-bytes', 200)]);

    PresignedStorage::get('https://storage.test/obj', $path);

    expect(file_get_contents($outside))->toBe('outside file')
        ->and(is_link($path))->toBeFalse()
        ->and(file_get_contents($path))->toBe('object-bytes');
});

it('leaves a symlinked destination and its target alone when the GET fails', function (): void {
    $outside = tempStoragePath();
    file_put_contents($outside, 'outside file');
    $path = tempStoragePath();
    symlink($outside, $path);

    Http::fake(['storage.test/*' => Http::response('error body', 503)]);

    catchStorageFailure(static fn (): int => PresignedStorage::get('https://storage.test/obj', $path));

    expect(file_get_contents($outside))->toBe('outside file')
        ->and(is_link($path))->toBeTrue();
});

it('never leaks the presigned query into exception text or the cause chain', function (string $scenario): void {
    fakeStorageCapturingOptions(static fn (Request $request): mixed => match ($scenario) {
        'transport fault', 'get transport fault' => connectFault($request),
        'unexpected error', 'get unexpected error' => throw new LogicException('Failed on '.$request->url()),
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
})->with(['transport fault', 'unexpected error', 'blank etag', 'denied', 'get transport fault', 'get unexpected error', 'get denied']);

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
