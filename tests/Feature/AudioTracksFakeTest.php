<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\AudioTrackData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Http\StoragePutSender;
use Lakeview\Sdk\Requests\AudioTracks\UpdateAudioTrackRequest;
use Lakeview\Sdk\Requests\Videos\CreateAudioTrackUploadRequest;
use Lakeview\Sdk\Requests\Videos\FinalizeAudioTrackUploadRequest;
use Lakeview\Sdk\Tests\Support\FakeStoragePutSender;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

function audioTrackEnvelope(array $attrOverrides = []): array
{
    return [
        'data' => [
            'id' => 'at-2',
            'type' => 'audio-tracks',
            'attributes' => array_merge([
                'key' => 'audio_1',
                'label' => 'French dub',
                'language' => 'fr',
                'is_primary' => false,
                'is_playable' => false,
            ], $attrOverrides),
        ],
    ];
}

it('Lakeview::audioTracks()->update() PATCHes the relabel and flattens the track into AudioTrackData', function (): void {
    $body = audioTrackEnvelope(['label' => null, 'language' => 'fr-CA', 'is_playable' => true]);
    expect($body)->toMatchResponseSchema('patch', '/v1/audio-tracks/{audioTrack}', 200);
    Saloon::fake([UpdateAudioTrackRequest::class => MockResponse::make($body, 200)]);

    $track = Lakeview::audioTracks()->update('at-2', ['label' => null, 'language' => 'fr-CA']);

    expect($track)->toBeInstanceOf(AudioTrackData::class)
        ->and($track->id)->toBe('at-2')
        ->and($track->key)->toBe('audio_1')
        ->and($track->label)->toBeNull()
        ->and($track->language)->toBe('fr-CA')
        ->and($track->isPrimary)->toBeFalse()
        ->and($track->isPlayable)->toBeTrue();

    Saloon::assertSent(function (UpdateAudioTrackRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::PATCH
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/audio-tracks/at-2'
            && $sent->body()->all() === ['label' => null, 'language' => 'fr-CA']
            && $sent->headers()->get('Idempotency-Key') !== null;
    });
});

it('Lakeview::audioTracks()->upload() creates the session, PUTs each part, and finalizes into AudioTrackData', function (): void {
    $sender = new FakeStoragePutSender;
    app()->instance(StoragePutSender::class, $sender);

    $file = sys_get_temp_dir().'/lkv-audio-'.bin2hex(random_bytes(6)).'.mp3';
    file_put_contents($file, '0123456789');
    register_shutdown_function(static fn () => @unlink($file));

    $plan = [
        'data' => [
            'id' => 'u-1',
            'type' => 'upload-sessions',
            'attributes' => [
                'file_name' => basename($file),
                'content_type' => 'audio/mpeg',
                'file_size' => 10,
                'part_size' => 4,
                'total_parts' => 3,
                'status' => 'pending',
                'video_id' => null,
                'purpose' => 'audio_track',
                'target_video_id' => 'vid-1',
                'created_at' => '2026-11-14T10:00:00Z',
                'updated_at' => '2026-11-14T10:00:00Z',
            ],
        ],
        'meta' => [
            'part_size' => 4,
            'total_parts' => 3,
            'presigned_urls' => array_map(static fn (int $n): array => [
                'part_number' => $n,
                'url' => "https://storage.test/uploads/u-1/parts/{$n}",
            ], [1, 2, 3]),
            'completed_parts' => [],
        ],
    ];
    $track = audioTrackEnvelope();
    expect($plan)->toMatchResponseSchema('post', '/v1/videos/{video}/audio-track-uploads', 201)
        ->and($track)->toMatchResponseSchema('post', '/v1/videos/{video}/audio-track-uploads/{uploadSession}/finalize', 201);
    Saloon::fake([
        CreateAudioTrackUploadRequest::class => MockResponse::make($plan, 201),
        FinalizeAudioTrackUploadRequest::class => MockResponse::make($track, 201),
    ]);

    $audioTrack = Lakeview::audioTracks()->upload('vid-1', $file, 142);

    expect($audioTrack)->toBeInstanceOf(AudioTrackData::class)
        ->and($audioTrack->id)->toBe('at-2')
        ->and($audioTrack->label)->toBe('French dub')
        ->and($audioTrack->language)->toBe('fr')
        ->and($audioTrack->isPlayable)->toBeFalse();

    expect(array_column($sender->calls, 'url'))->toBe([
        'https://storage.test/uploads/u-1/parts/1',
        'https://storage.test/uploads/u-1/parts/2',
        'https://storage.test/uploads/u-1/parts/3',
    ])->and(array_column($sender->calls, 'content'))->toBe(['0123', '4567', '89']);

    Saloon::assertSent(function (CreateAudioTrackUploadRequest $request, Response $response) use ($file): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::POST
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/videos/vid-1/audio-track-uploads'
            && $sent->body()->all() === ['file_name' => basename($file), 'file_size' => 10, 'content_type' => 'audio/mpeg']
            && $sent->headers()->get('Idempotency-Key') !== null;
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
            ]
            && $sent->headers()->get('Idempotency-Key') !== null;
    });
});
