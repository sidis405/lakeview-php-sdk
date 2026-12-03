<?php

declare(strict_types=1);

use Lakeview\Sdk\Facades\Lakeview;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

it('renames and deletes a Tag by id', function (): void {
    Saloon::fake([
        MockResponse::make(['data' => ['type' => 'tags', 'id' => '8', 'attributes' => [
            'name' => 'product-demo', 'team_id' => 3, 'created_by' => null,
        ]]]),
        MockResponse::make('', 204),
    ]);

    $tag = Lakeview::videos()->renameTag('tag/8', 'Product demo');
    Lakeview::videos()->deleteTag('tag/8');

    expect($tag->id)->toBe('8')->and($tag->name)->toBe('product-demo');

    Saloon::assertSent(fn (Request $request, Response $response): bool => $response->getPendingRequest()->getMethod() === Method::PATCH
        && $request->resolveEndpoint() === '/tags/tag%2F8'
        && $response->getPendingRequest()->body()->all() === ['name' => 'Product demo']
        && $response->getPendingRequest()->headers()->get('Idempotency-Key') !== null);

    Saloon::assertSent(fn (Request $request, Response $response): bool => $response->getPendingRequest()->getMethod() === Method::DELETE
        && $request->resolveEndpoint() === '/tags/tag%2F8'
        && $response->getPendingRequest()->headers()->get('Idempotency-Key') !== null);
});

it('reads a Transcript and sends only the changed segments with its version', function (): void {
    $transcript = ['data' => ['type' => 'transcripts', 'id' => 'video-1', 'attributes' => [
        'language' => 'en', 'version' => 2, 'rebuilds_captions' => true,
        'segments' => [['id' => 0, 'start' => 0, 'end' => 5.5, 'text' => 'Welcome.', 'speaker' => null, 'speaker_name' => null]],
    ]]];
    $corrected = $transcript;
    $corrected['data']['attributes']['version'] = 3;
    $corrected['data']['attributes']['segments'][0]['text'] = 'Welcome back.';

    Saloon::fake([MockResponse::make($transcript), MockResponse::make($corrected)]);

    $current = Lakeview::videos()->transcript('video/1');
    $changes = [['id' => $current->segments[0]->id, 'text' => 'Welcome back.']];
    $saved = Lakeview::videos()->correctTranscript('video/1', $current->version, $changes);

    expect($current->id)->toBe('video-1')
        ->and($current->language)->toBe('en')
        ->and($current->rebuildsCaptions)->toBeTrue()
        ->and($current->segments[0]->toArray())->toBe([
            'id' => 0, 'start' => 0.0, 'end' => 5.5, 'text' => 'Welcome.', 'speaker' => null, 'speakerName' => null,
        ])
        ->and($saved->version)->toBe(3)
        ->and($saved->segments[0]->text)->toBe('Welcome back.');

    Saloon::assertSent(fn (Request $request, Response $response): bool => $response->getPendingRequest()->getMethod() === Method::GET
        && $request->resolveEndpoint() === '/videos/video%2F1/transcript');
    Saloon::assertSent(fn (Request $request, Response $response): bool => $response->getPendingRequest()->getMethod() === Method::PUT
        && $request->resolveEndpoint() === '/videos/video%2F1/transcript'
        && $response->getPendingRequest()->body()->all() === ['version' => 2, 'segments' => $changes]
        && $response->getPendingRequest()->headers()->get('Idempotency-Key') !== null);
});

it('exports a Transcript in the requested format', function (): void {
    $content = "WEBVTT\n\n00:00:00.000 --> 00:00:05.500\nWelcome.\n";
    Saloon::fake([MockResponse::make(['data' => ['type' => 'transcript-exports', 'id' => 'video-1.vtt', 'attributes' => [
        'format' => 'vtt', 'filename' => 'video-1-transcript.vtt', 'content' => $content,
    ]]])]);

    $file = Lakeview::videos()->exportTranscript('video/1', 'vtt');

    expect($file->id)->toBe('video-1.vtt')
        ->and($file->format)->toBe('vtt')
        ->and($file->filename)->toBe('video-1-transcript.vtt')
        ->and($file->content)->toBe($content);

    Saloon::assertSent(fn (Request $request, Response $response): bool => $response->getPendingRequest()->getMethod() === Method::GET
        && $request->resolveEndpoint() === '/videos/video%2F1/transcript/export'
        && $request->query()->all() === ['format' => 'vtt']);
});
