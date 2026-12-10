<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\HlsLinkData;
use Lakeview\Sdk\Data\ScreeningData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\Screenings\CancelScreeningRequest;
use Lakeview\Sdk\Requests\Screenings\CreateHlsLinkRequest;
use Lakeview\Sdk\Requests\Screenings\CreateScreeningRequest;
use Lakeview\Sdk\Requests\Screenings\GetScreeningPlaybackRequest;
use Lakeview\Sdk\Requests\Screenings\GetScreeningRequest;
use Lakeview\Sdk\Requests\Screenings\ListHlsLinksRequest;
use Lakeview\Sdk\Requests\Screenings\ListScreeningsRequest;
use Lakeview\Sdk\Requests\Screenings\UpdateScreeningRequest;
use Lakeview\Sdk\Requests\Videos\DeleteWatchLinkRequest;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

/**
 * @param  array<string, mixed>  $attributes
 * @return array<string, mixed>
 */
function screeningResource(array $attributes = [], string $id = '01jh8r7s9t0v1w2x3y4z5a6b7e'): array
{
    return [
        'id' => $id,
        'type' => 'screenings',
        'attributes' => array_merge([
            'title' => 'Product launch premiere',
            'label' => 'Premiere',
            'status' => 'scheduled',
            'starts_at' => '2026-01-20T16:00:00Z',
            'ended_at' => null,
            'loops' => false,
            'items' => [['video_id' => '01jh8r7s9t0v1w2x3y4z5a6b7c', 'duration_ms' => 600000]],
            'clock' => true,
        ], $attributes),
    ];
}

it('Lakeview::screenings()->create() books a premiere and reads back the Screening', function (): void {
    Saloon::fake([CreateScreeningRequest::class => MockResponse::make(['data' => screeningResource()], 201)]);

    $screening = Lakeview::screenings()->create([
        'title' => 'Product launch premiere',
        'label' => 'Premiere',
        'starts_at' => '2026-01-20T16:00:00Z',
        'video_id' => '01jh8r7s9t0v1w2x3y4z5a6b7c',
    ]);

    expect($screening)->toBeInstanceOf(ScreeningData::class)
        ->and($screening->id)->toBe('01jh8r7s9t0v1w2x3y4z5a6b7e')
        ->and($screening->title)->toBe('Product launch premiere')
        ->and($screening->label)->toBe('Premiere')
        ->and($screening->status)->toBe('scheduled')
        ->and($screening->startsAt)->toBe('2026-01-20T16:00:00Z')
        ->and($screening->endedAt)->toBeNull()
        ->and($screening->loops)->toBeFalse()
        ->and($screening->items)->toBe([['videoId' => '01jh8r7s9t0v1w2x3y4z5a6b7c', 'durationMs' => 600000]]);

    Saloon::assertSent(function (CreateScreeningRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::POST
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/screenings'
            && $sent->body()?->all() === ['title' => 'Product launch premiere', 'label' => 'Premiere', 'starts_at' => '2026-01-20T16:00:00Z', 'video_id' => '01jh8r7s9t0v1w2x3y4z5a6b7c']
            && $sent->headers()->get('Idempotency-Key') !== null;
    });
});

it('Lakeview::screenings() lists, reads, updates and cancels on the right addresses', function (Closure $call, string $request, Method $method, string $path, ?array $body): void {
    Saloon::fake([
        ListScreeningsRequest::class => fn (PendingRequest $pending): MockResponse => MockResponse::make(listPage([screeningResource(), screeningResource(['loops' => true], '01jh8r7s9t0v1w2x3y4z5a6b7f')], 1, 1, 'https://lakeview.test/api/v1/screenings'), 200),
        GetScreeningRequest::class => MockResponse::make(['data' => screeningResource()], 200),
        UpdateScreeningRequest::class => MockResponse::make(['data' => screeningResource()], 200),
        CancelScreeningRequest::class => MockResponse::make(['data' => screeningResource(['status' => 'cancelled'])], 200),
    ]);

    $call();

    Saloon::assertSent(function (object $sentRequest, Response $response) use ($request, $method, $path, $body): bool {
        $sent = $response->getPendingRequest();

        return $sentRequest instanceof $request
            && $sent->getMethod() === $method
            && $sent->getUrl() === 'https://withlakeview.com/api/v1'.$path
            && ($body === null || $sent->body()?->all() === $body);
    });
})->with([
    'list' => [fn (): array => Lakeview::screenings()->list(), ListScreeningsRequest::class, Method::GET, '/screenings', null],
    'get' => [fn (): ScreeningData => Lakeview::screenings()->get('scr-1'), GetScreeningRequest::class, Method::GET, '/screenings/scr-1', null],
    'update' => [fn (): ScreeningData => Lakeview::screenings()->update('scr-1', ['items' => [['video_id' => 'vid-2']]]), UpdateScreeningRequest::class, Method::PATCH, '/screenings/scr-1', ['items' => [['video_id' => 'vid-2']]]],
    'update title, label and loop' => [fn (): ScreeningData => Lakeview::screenings()->update('scr-1', ['title' => 'Launch replay', 'label' => 'Replay', 'loops' => true]), UpdateScreeningRequest::class, Method::PATCH, '/screenings/scr-1', ['title' => 'Launch replay', 'label' => 'Replay', 'loops' => true]],
    'cancel' => [fn (): ScreeningData => Lakeview::screenings()->cancel('scr-1'), CancelScreeningRequest::class, Method::POST, '/screenings/scr-1/cancel', null],
]);

it('Lakeview::screenings()->playback() gives the pass address and the Screening id a player sends to it', function (): void {
    Saloon::fake([GetScreeningPlaybackRequest::class => MockResponse::make(['data' => [
        'id' => 'scr-1',
        'type' => 'screening-playbacks',
        'attributes' => ['screening_id' => 'scr-1', 'pass_url' => 'https://play.withlakeview.com/pass'],
    ]], 200)]);

    $playback = Lakeview::screenings()->playback('scr-1');

    expect($playback->screeningId)->toBe('scr-1')
        ->and($playback->passUrl)->toBe('https://play.withlakeview.com/pass')
        ->and($playback->passRequest('user-42'))->toBe(['screening' => 'scr-1', 'viewer_ref' => 'user-42'])
        ->and($playback->passRequest())->toBe(['screening' => 'scr-1']);

    Saloon::assertSent(fn (GetScreeningPlaybackRequest $request, Response $response): bool => $response->getPendingRequest()->getUrl() === 'https://withlakeview.com/api/v1/screenings/scr-1/playback');
});

it('Lakeview::screenings() reads a playlist\'s clock', function (): void {
    Saloon::fake([GetScreeningRequest::class => MockResponse::make(['data' => screeningResource(['clock' => false, 'status' => 'playing'])], 200)]);

    expect(Lakeview::screenings()->get('scr-1')->clock)->toBeFalse();
});

/**
 * @param  array<string, mixed>  $attributes
 * @return array<string, mixed>
 */
function hlsLinkResource(array $attributes = []): array
{
    return [
        'id' => '01jh8r7s9t0v1w2x3y4z5a6b7h',
        'type' => 'hls-links',
        'attributes' => array_merge([
            'team_id' => 7,
            'created_by' => ['type' => 'user', 'id' => 3],
            'screening_id' => '01jh8r7s9t0v1w2x3y4z5a6b7g',
            'label' => 'Lounge partner A',
            'url' => 'https://play.withlakeview.com/hls/secret/master.m3u8',
            'status' => 'active',
            'expires_at' => '2026-02-14T10:30:00.000000Z',
            'last_accessed_at' => null,
            'plays' => 0,
            'last_played_at' => null,
            'created_at' => '2026-01-15T10:30:00.000000Z',
        ], $attributes),
    ];
}

it('Lakeview::screenings() makes, lists and revokes HLS links, and every link carries its address', function (): void {
    Saloon::fake([
        CreateHlsLinkRequest::class => MockResponse::make(['data' => hlsLinkResource()], 201),
        ListHlsLinksRequest::class => MockResponse::make(['data' => [hlsLinkResource()]], 200),
        DeleteWatchLinkRequest::class => MockResponse::make('', 204),
    ]);

    $link = Lakeview::screenings()->createHlsLink('01jh8r7s9t0v1w2x3y4z5a6b7g', ['label' => 'Lounge partner A', 'expiry' => '30d']);
    $listed = Lakeview::screenings()->hlsLinks('01jh8r7s9t0v1w2x3y4z5a6b7g');
    Lakeview::screenings()->revokeHlsLink($link->id);

    expect($link)->toBeInstanceOf(HlsLinkData::class)
        ->and($link->screeningId)->toBe('01jh8r7s9t0v1w2x3y4z5a6b7g')
        ->and($link->label)->toBe('Lounge partner A')
        ->and($link->url)->toBe('https://play.withlakeview.com/hls/secret/master.m3u8')
        ->and($link->status)->toBe('active')
        ->and($link->expiresAt)->toBe('2026-02-14T10:30:00.000000Z')
        ->and($link->plays)->toBe(0)
        ->and($link->lastPlayedAt)->toBeNull()
        ->and($listed)->toHaveCount(1)
        ->and($listed[0]->url)->toBe($link->url);

    Saloon::assertSent(fn (CreateHlsLinkRequest $request, Response $response): bool => $response->getPendingRequest()->getMethod() === Method::POST
        && $response->getPendingRequest()->getUrl() === 'https://withlakeview.com/api/v1/screenings/01jh8r7s9t0v1w2x3y4z5a6b7g/hls-links'
        && $response->getPendingRequest()->body()?->all() === ['label' => 'Lounge partner A', 'expiry' => '30d']);
    Saloon::assertSent(fn (ListHlsLinksRequest $request, Response $response): bool => $response->getPendingRequest()->getUrl() === 'https://withlakeview.com/api/v1/screenings/01jh8r7s9t0v1w2x3y4z5a6b7g/hls-links');
    Saloon::assertSent(fn (DeleteWatchLinkRequest $request, Response $response): bool => $response->getPendingRequest()->getMethod() === Method::DELETE
        && $response->getPendingRequest()->getUrl() === 'https://withlakeview.com/api/v1/watch-links/01jh8r7s9t0v1w2x3y4z5a6b7h');
});

it('an HLS link carries the Plays its screens started and when the last one was', function (): void {
    Saloon::fake([
        ListHlsLinksRequest::class => MockResponse::make(['data' => [hlsLinkResource(['plays' => 1284, 'last_played_at' => '2026-01-16T09:12:00.000000Z'])]], 200),
    ]);

    $link = Lakeview::screenings()->hlsLinks('01jh8r7s9t0v1w2x3y4z5a6b7g')[0];

    expect($link->plays)->toBe(1284)
        ->and($link->lastPlayedAt)->toBe('2026-01-16T09:12:00.000000Z');
});
