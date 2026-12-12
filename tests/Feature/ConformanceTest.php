<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Lakeview\Sdk\Http\Middleware\VerifyWebhookSignature;
use Lakeview\Sdk\Lakeview;
use Lakeview\Sdk\Tests\Support\Conformance\ConformanceCall;
use Lakeview\Sdk\Tests\Support\Conformance\ConformanceCases;
use Lakeview\Sdk\Tests\Support\Conformance\ScriptedHttp;
use Lakeview\Sdk\Tests\Support\OpenApiSpec;

afterEach(fn () => ScriptedHttp::uninstall());

/** Orders the keys of every object in a value, so the order a case writes them in does not matter. */
function keySorted(mixed $value): mixed
{
    if (! is_array($value)) {
        return $value;
    }

    $value = array_map(keySorted(...), $value);

    if (! array_is_list($value)) {
        ksort($value);
    }

    return $value;
}

/**
 * The Lakeview SDKs in other languages run the same cases, so a case that passes here
 * describes behaviour they all share. `conformance/README.md` defines the case format.
 */
it('behaves as the shared conformance case says', function (array $case): void {
    if ($case['kind'] === 'webhook') {
        config()->set('lakeview-sdk.webhook.secret', $case['secrets']);
        Route::post('/conformance-webhook', fn (): string => 'ok')->middleware(VerifyWebhookSignature::class);

        $headers = $case['signature'] === null ? [] : ['HTTP_SIGNATURE' => $case['signature']];
        $status = $this->call('POST', '/conformance-webhook', [], [], [], $headers, $case['body'])->status();

        // A refusal is the middleware's 403. Any other status means it broke, which is not a refusal.
        expect($status)->toBe($case['expect']['valid'] ? 200 : 403);

        return;
    }

    $http = new ScriptedHttp($case['exchanges']);
    $http->install();

    $call = new ConformanceCall($case);

    try {
        $outcome = $call->run();
    } finally {
        $call->cleanUp();
    }

    $expect = $case['expect'];

    expect($http->problems())->toBe([])
        ->and($outcome['strays'])->toBe([], 'Files were written outside the destination.');

    if (array_key_exists('error', $expect)) {
        expect(array_key_exists('error', $outcome))->toBeTrue('The call returned, but the case expects an error.')
            ->and(keySorted(array_intersect_key($outcome['error'], $expect['error'])))->toBe(keySorted($expect['error']));
    } else {
        expect(array_key_exists('error', $outcome))->toBeFalse('The case expects a result, but the call failed: '.json_encode($outcome['error'] ?? null))
            ->and(keySorted($outcome['result']))->toBe(keySorted($expect['result']));
    }

    if (array_key_exists('progress', $expect)) {
        expect(keySorted($outcome['progress']))->toBe(keySorted($expect['progress']));
    }

    if (array_key_exists('files', $expect)) {
        expect(keySorted($outcome['files']))->toBe(keySorted($expect['files']));
    }
})->with(fn (): array => ConformanceCases::all());

/**
 * `names.json` is what keeps one operation under one name in every SDK. Its names come
 * from this SDK, so each row has to name a method that exists here.
 */
it('has the resource and method that names.json gives every spec operation', function (): void {
    $rows = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/names.json'), true, flags: JSON_THROW_ON_ERROR);
    $lakeview = new Lakeview('https://api.example.test/api/v1', 'test-token');
    $missing = [];

    foreach ($rows as $row) {
        foreach ([$row['resource'].'.'.$row['method'], ...$row['also']] as $name) {
            [$resource, $method] = explode('.', $name);

            if (! method_exists($lakeview, $resource) || ! method_exists($lakeview->{$resource}(), $method)) {
                $missing[] = $name;
            }
        }
    }

    $specOperations = [];
    foreach (OpenApiSpec::spec()['paths'] as $methods) {
        foreach ($methods as $operation) {
            if (is_array($operation) && isset($operation['operationId'])) {
                $specOperations[] = $operation['operationId'];
            }
        }
    }

    expect($missing)->toBe([])
        ->and(array_values(array_diff($specOperations, array_column($rows, 'operation_id'))))->toBe([], 'Spec operations with no row in names.json.')
        ->and(array_values(array_diff(array_column($rows, 'operation_id'), $specOperations)))->toBe([], 'names.json rows for operations the spec does not have.');
});
