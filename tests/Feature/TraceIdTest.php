<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\Account\GetAccountStorageRequest;
use Lakeview\Sdk\Requests\Folders\ListFoldersRequest;
use Lakeview\Sdk\Requests\GetCapabilitiesRequest;
use Lakeview\Sdk\Requests\Imports\CreateImportRequest;
use Lakeview\Sdk\Requests\Videos\GetVideoRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

it('sends the Trace Id from Context unchanged', function (string $requestClass, array $body, Closure $call): void {
    $mock = Saloon::fake([$requestClass => MockResponse::make($body, 200)]);

    // Not a ULID: the SDK passes the caller's id through and leaves its rules to Lakeview.
    Context::add('trace_id', 'caller-trace-1');

    $call();

    expect($mock->getLastPendingRequest()->headers()->get('X-Trace-Id'))->toBe('caller-trace-1');
})->with([
    'capabilities' => [GetCapabilitiesRequest::class, capabilitiesEnvelope(), fn (): mixed => Lakeview::capabilities()],
    'account storage' => [GetAccountStorageRequest::class, storageEnvelope(), fn (): mixed => Lakeview::account()->storage()],
    'video' => [GetVideoRequest::class, videoEnvelope(), fn (): mixed => Lakeview::videos()->get('vid-1')],
    'folder list' => [ListFoldersRequest::class, folderListPage([]), fn (): mixed => Lakeview::folders()->list()],
    'import create' => [CreateImportRequest::class, importEnvelope('queued', ['total' => 1, 'landed' => 0, 'failed' => 0, 'skipped' => 0]), fn (): mixed => Lakeview::imports()->createFromUrl('https://cdn.example.com/master.mp4')],
]);

it('sends a padded Trace Id as it is, without trimming it', function (): void {
    $mock = Saloon::fake([GetCapabilitiesRequest::class => MockResponse::make(capabilitiesEnvelope(), 200)]);
    Context::add('trace_id', ' caller-trace-1 ');

    Lakeview::capabilities();

    expect($mock->getLastPendingRequest()->headers()->get('X-Trace-Id'))->toBe(' caller-trace-1 ');
});

it('mints a ULID Trace Id when Context has no usable one, and stores it in Context', function (Closure $arrangeContext): void {
    $mock = Saloon::fake([GetCapabilitiesRequest::class => MockResponse::make(capabilitiesEnvelope(), 200)]);

    $arrangeContext();

    Lakeview::capabilities();

    $sent = $mock->getLastPendingRequest()->headers()->get('X-Trace-Id');

    expect(Str::isUlid($sent))->toBeTrue()
        ->and(Context::get('trace_id'))->toBe($sent);
})->with([
    'key missing' => [fn (): null => null],
    'key holds null' => [fn (): mixed => Context::add('trace_id')],
    'key holds an empty string' => [fn (): mixed => Context::add('trace_id', '')],
    'key holds a non-string' => [fn (): mixed => Context::add('trace_id', 12345)],
    'key holds a single space' => [fn (): mixed => Context::add('trace_id', ' ')],
    'key holds only tabs and line breaks' => [fn (): mixed => Context::add('trace_id', "\t\r\n")],
    'key holds a form feed' => [fn (): mixed => Context::add('trace_id', "\f")],
    'key holds Unicode spaces' => [fn (): mixed => Context::add('trace_id', "\u{00A0}\u{2003}\u{3000}")],
]);

it('reads the Trace Id when each request goes out, not when the connector is built', function (): void {
    $mock = Saloon::fake([GetCapabilitiesRequest::class => MockResponse::make(capabilitiesEnvelope(), 200)]);
    $connector = fakeConnector();

    Context::add('trace_id', 'first-trace');
    $connector->send(new GetCapabilitiesRequest);

    Context::add('trace_id', 'second-trace');
    $connector->send(new GetCapabilitiesRequest);

    expect($mock->getLastPendingRequest()->headers()->get('X-Trace-Id'))->toBe('second-trace');
});

it('resends the same Trace Id when a request is retried', function (): void {
    $mock = Saloon::fake([
        MockResponse::make(['errors' => []], 503),
        MockResponse::make(capabilitiesEnvelope(), 200),
    ]);

    // Context starts empty, so the retry must reuse the id the first attempt minted.
    fakeConnector(tries: 2, retryInterval: 0)->send(new GetCapabilitiesRequest);

    $recorded = $mock->getRecordedResponses();

    expect($recorded)->toHaveCount(2);

    $firstId = $recorded[0]->getPendingRequest()->headers()->get('X-Trace-Id');
    $secondId = $recorded[1]->getPendingRequest()->headers()->get('X-Trace-Id');

    expect(Str::isUlid($firstId))->toBeTrue()
        ->and($secondId)->toBe($firstId);
});

it('sends the Context Trace Id even when the request sets its own X-Trace-Id header', function (): void {
    $mock = Saloon::fake([GetCapabilitiesRequest::class => MockResponse::make(capabilitiesEnvelope(), 200)]);
    Context::add('trace_id', 'context-trace');

    $request = new GetCapabilitiesRequest;
    $request->headers()->add('X-Trace-Id', 'hand-set-trace');
    fakeConnector()->send($request);

    expect($mock->getLastPendingRequest()->headers()->get('X-Trace-Id'))->toBe('context-trace');
});
