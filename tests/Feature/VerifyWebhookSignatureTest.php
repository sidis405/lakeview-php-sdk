<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Lakeview\Sdk\Http\Middleware\VerifyWebhookSignature;

beforeEach(function (): void {
    config()->set('lakeview-sdk.webhook.secret', 'test-secret');

    Route::post('/webhook-test', fn (): Illuminate\Contracts\Routing\ResponseFactory|\Illuminate\Http\Response => response('ok'))
        ->middleware(VerifyWebhookSignature::class);
});

it('passes a request with a valid HMAC-SHA256 signature', function (): void {
    $body = '{"event":"operation.succeeded","data":{}}';
    $signature = hash_hmac('sha256', $body, 'test-secret');

    $this->call('POST', '/webhook-test', [], [], [], ['HTTP_SIGNATURE' => $signature], $body)
        ->assertOk();
});

it('rejects a request with a tampered body', function (): void {
    $body = '{"event":"operation.succeeded","data":{}}';
    $signature = hash_hmac('sha256', $body, 'test-secret');

    $tamperedBody = '{"event":"operation.succeeded","data":{},"injected":true}';

    $this->call('POST', '/webhook-test', [], [], [], ['HTTP_SIGNATURE' => $signature], $tamperedBody)
        ->assertForbidden();
});

it('rejects a replay after the webhook secret is rotated', function (): void {
    $body = '{"event":"operation.succeeded","data":{}}';
    $signatureUnderOldSecret = hash_hmac('sha256', $body, 'test-secret');

    config()->set('lakeview-sdk.webhook.secret', 'rotated-secret');

    $this->call('POST', '/webhook-test', [], [], [], ['HTTP_SIGNATURE' => $signatureUnderOldSecret], $body)
        ->assertForbidden();
});

it('rejects a request with no Signature header', function (): void {
    $body = '{"event":"operation.succeeded","data":{}}';

    $this->call('POST', '/webhook-test', [], [], [], [], $body)
        ->assertForbidden();
});

it('rejects every request when no signing secret is configured', function (): void {
    config()->set('lakeview-sdk.webhook.secret');

    $body = '{"event":"operation.succeeded","data":{}}';
    $signature = hash_hmac('sha256', $body, 'test-secret');

    $this->call('POST', '/webhook-test', [], [], [], ['HTTP_SIGNATURE' => $signature], $body)
        ->assertForbidden();
});

it('rejects every request when the configured secret is an empty string', function (): void {
    config()->set('lakeview-sdk.webhook.secret', '');

    $body = '{"event":"operation.succeeded","data":{}}';
    $signature = hash_hmac('sha256', $body, '');

    $this->call('POST', '/webhook-test', [], [], [], ['HTTP_SIGNATURE' => $signature], $body)
        ->assertForbidden();
});

it('verifies through the registered lakeview.webhook middleware alias', function (): void {
    Route::post('/webhook-alias', fn (): Illuminate\Contracts\Routing\ResponseFactory|\Illuminate\Http\Response => response('ok'))
        ->middleware('lakeview.webhook');

    $body = '{"event":"operation.succeeded","data":{}}';
    $signature = hash_hmac('sha256', $body, 'test-secret');

    $this->call('POST', '/webhook-alias', [], [], [], ['HTTP_SIGNATURE' => $signature], $body)
        ->assertOk();

    $this->call('POST', '/webhook-alias', [], [], [], ['HTTP_SIGNATURE' => 'wrong'], $body)
        ->assertForbidden();
});

it('uses hash_equals for constant-time comparison rather than raw equality operators', function (): void {
    $source = file_get_contents(
        dirname(__DIR__, 2).'/src/Http/Middleware/VerifyWebhookSignature.php'
    );

    expect($source)
        ->toContain('hash_equals(')
        ->not->toMatch('/\$expected\s*={2,3}\s*\$received/')
        ->not->toMatch('/\$received\s*={2,3}\s*\$expected/');
});
