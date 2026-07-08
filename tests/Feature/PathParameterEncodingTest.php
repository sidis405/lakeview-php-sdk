<?php

declare(strict_types=1);

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Requests\Assets\AttachAssetRequest;
use Lakeview\Sdk\Requests\LiveStreams\EndLiveStreamRequest;
use Lakeview\Sdk\Requests\Videos\GetVideoRequest;

/**
 * Guards MED-severity path-injection: a consumer may route their own
 * untrusted input into an id (`videos()->get($userSuppliedId)`). Without
 * percent-encoding, a value containing '/', '..', '?', or '#' would rewrite
 * the resolved endpoint or splice in a query string under the caller's
 * bearer token. Every parameterized Request must run its path parameter(s)
 * through {@see EncodesPathParameters}.
 */
const PATH_INJECTION_PAYLOAD = '../account/api-tokens';

it('percent-encodes a malicious id in a single-parameter path', function (): void {
    $endpoint = (new GetVideoRequest(PATH_INJECTION_PAYLOAD))->resolveEndpoint();

    expect($endpoint)->toBe('/videos/..%2Faccount%2Fapi-tokens')
        ->and($endpoint)->not->toContain('../account')
        ->and($endpoint)->not->toContain('?')
        ->and($endpoint)->not->toContain('#');
});

it('percent-encodes a malicious id when the parameter sits in the middle of the path', function (): void {
    $endpoint = (new AttachAssetRequest(
        videoId: PATH_INJECTION_PAYLOAD,
        language: 'en',
        fileContents: 'WEBVTT',
        fileName: 'captions.vtt',
    ))->resolveEndpoint();

    expect($endpoint)->toBe('/videos/..%2Faccount%2Fapi-tokens/assets')
        ->and($endpoint)->not->toContain('../account')
        ->and($endpoint)->not->toContain('?')
        ->and($endpoint)->not->toContain('#');
});

it('percent-encodes a malicious id when the path has a fixed suffix', function (): void {
    $endpoint = (new EndLiveStreamRequest(PATH_INJECTION_PAYLOAD))->resolveEndpoint();

    expect($endpoint)->toBe('/live-streams/..%2Faccount%2Fapi-tokens/end')
        ->and($endpoint)->not->toContain('../account')
        ->and($endpoint)->not->toContain('?')
        ->and($endpoint)->not->toContain('#');
});

it('encodes query- and fragment-injecting characters out of a malicious id', function (): void {
    $endpoint = (new GetVideoRequest('vid-1?foo=bar#frag'))->resolveEndpoint();

    expect($endpoint)->not->toContain('?')
        ->and($endpoint)->not->toContain('#')
        ->and($endpoint)->toBe('/videos/vid-1%3Ffoo%3Dbar%23frag');
});

it('leaves an ordinary id unchanged', function (): void {
    expect((new GetVideoRequest('vid-123'))->resolveEndpoint())->toBe('/videos/vid-123');
});
