<?php

declare(strict_types=1);

use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\AudioTracks\UpdateAudioTrackRequest;
use Lakeview\Sdk\Requests\Videos\CreateAudioTrackUploadRequest;
use Lakeview\Sdk\Requests\Videos\FinalizeAudioTrackUploadRequest;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

it('Lakeview::audioTracks()->update() PATCHes the relabel and flattens the track into AudioTrackData', function (): void {
    $body = audioTrackEnvelope(['label' => null, 'language' => 'fr-CA', 'is_playable' => true]);
    expect($body)->toMatchResponseSchema('patch', '/v1/audio-tracks/{audioTrack}', 200);
    Saloon::fake([UpdateAudioTrackRequest::class => MockResponse::make($body, 200)]);

    $track = Lakeview::audioTracks()->update('at-2', ['label' => null, 'language' => 'fr-CA']);

    expect($track->id)->toBe('at-2')
        ->and($track->key)->toBe('audio_1')
        ->and($track->label)->toBeNull()
        ->and($track->language)->toBe('fr-CA')
        ->and($track->isPrimary)->toBeFalse()
        ->and($track->isPlayable)->toBeTrue();

    Saloon::assertSent(function (UpdateAudioTrackRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::PATCH
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/audio-tracks/at-2'
            && $sent->body()->all() === ['label' => null, 'language' => 'fr-CA'];
    });
});

it('Lakeview::audioTracks()->upload() creates the session, PUTs each part, and finalizes into AudioTrackData', function (): void {
    fakeStorage();

    $file = tempUploadFile('0123456789', '.mp3');
    $plan = uploadPlanEnvelope([1, 2, 3]);
    $track = audioTrackEnvelope();
    expect($plan)->toMatchResponseSchema('post', '/v1/videos/{video}/audio-track-uploads', 201)
        ->and($track)->toMatchResponseSchema('post', '/v1/videos/{video}/audio-track-uploads/{uploadSession}/finalize', 201);
    Saloon::fake([
        CreateAudioTrackUploadRequest::class => MockResponse::make($plan, 201),
        FinalizeAudioTrackUploadRequest::class => MockResponse::make($track, 201),
    ]);

    $audioTrack = Lakeview::audioTracks()->upload('vid-1', $file, 142);

    expect($audioTrack->id)->toBe('at-2')
        ->and($audioTrack->label)->toBe('French dub')
        ->and($audioTrack->language)->toBe('fr')
        ->and($audioTrack->isPlayable)->toBeFalse();

    expect(array_column(storageCalls(), 'url'))->toBe([
        'https://storage.test/uploads/u-1/parts/1',
        'https://storage.test/uploads/u-1/parts/2',
        'https://storage.test/uploads/u-1/parts/3',
    ])->and(array_column(storageCalls(), 'content'))->toBe(['0123', '4567', '89']);

    Saloon::assertSent(function (CreateAudioTrackUploadRequest $request, Response $response) use ($file): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::POST
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/videos/vid-1/audio-track-uploads'
            && $sent->body()->all() === ['file_name' => basename($file), 'file_size' => 10, 'content_type' => 'audio/mpeg'];
    });

    Saloon::assertSent(function (FinalizeAudioTrackUploadRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::POST
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/videos/vid-1/audio-track-uploads/u-1/finalize'
            && $sent->body()->all() === [
                'declared_duration_seconds' => 142,
                'parts' => [
                    ['part_number' => 1, 'etag' => 'put-etag-1'],
                    ['part_number' => 2, 'etag' => 'put-etag-2'],
                    ['part_number' => 3, 'etag' => 'put-etag-3'],
                ],
            ];
    });
});

it('Lakeview::audioTracks()->upload() skips parts the plan reports as done and still finalizes every part', function (): void {
    fakeStorage();

    $plan = uploadPlanEnvelope([2, 3], [['part_number' => 1, 'etag' => 'done-etag-1']]);
    expect($plan)->toMatchResponseSchema('post', '/v1/videos/{video}/audio-track-uploads', 201);
    Saloon::fake([
        CreateAudioTrackUploadRequest::class => MockResponse::make($plan, 201),
        FinalizeAudioTrackUploadRequest::class => MockResponse::make(audioTrackEnvelope(), 201),
    ]);

    Lakeview::audioTracks()->upload('vid-1', tempUploadFile('0123456789', '.mp3'), 142);

    expect(array_column(storageCalls(), 'url'))->toBe([
        'https://storage.test/uploads/u-1/parts/2',
        'https://storage.test/uploads/u-1/parts/3',
    ]);

    Saloon::assertSent(fn (FinalizeAudioTrackUploadRequest $request, Response $response): bool => $response->getPendingRequest()->body()->all()['parts'] === [
        ['part_number' => 1, 'etag' => 'done-etag-1'],
        ['part_number' => 2, 'etag' => 'put-etag-1'],
        ['part_number' => 3, 'etag' => 'put-etag-2'],
    ]);
});
