<?php

declare(strict_types=1);

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Requests\Assets\AttachAssetRequest;
use Lakeview\Sdk\Requests\LiveStreams\EndLiveStreamRequest;

/**
 * A caller may pass untrusted input as an id. Left unencoded, '/', '..', '?' or '#'
 * could point the request at a different endpoint or add a query string, sent with the
 * caller's API Token. So every Request with a path parameter uses {@see EncodesPathParameters}.
 */
const PATH_INJECTION_PAYLOAD = '../team/tokens';

it('percent-encodes a malicious id when the parameter sits in the middle of the path', function (): void {
    $endpoint = new AttachAssetRequest(
        videoId: PATH_INJECTION_PAYLOAD,
        language: 'en',
        fileContents: 'WEBVTT',
        fileName: 'captions.vtt',
    )->resolveEndpoint();

    expect($endpoint)->toBe('/videos/..%2Fteam%2Ftokens/assets')
        ->and($endpoint)->not->toContain('../team')
        ->and($endpoint)->not->toContain('?')
        ->and($endpoint)->not->toContain('#');
});

it('percent-encodes a malicious id when the path has a fixed suffix', function (): void {
    $endpoint = new EndLiveStreamRequest(PATH_INJECTION_PAYLOAD)->resolveEndpoint();

    expect($endpoint)->toBe('/live-streams/..%2Fteam%2Ftokens/end')
        ->and($endpoint)->not->toContain('../team')
        ->and($endpoint)->not->toContain('?')
        ->and($endpoint)->not->toContain('#');
});
