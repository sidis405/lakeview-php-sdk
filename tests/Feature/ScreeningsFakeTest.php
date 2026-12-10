<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\ScreeningData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\Screenings\CancelScreeningRequest;
use Lakeview\Sdk\Requests\Screenings\CreateScreeningRequest;
use Lakeview\Sdk\Requests\Screenings\GetScreeningPlaybackRequest;
use Lakeview\Sdk\Requests\Screenings\GetScreeningRequest;
use Lakeview\Sdk\Requests\Screenings\ListScreeningsRequest;
use Lakeview\Sdk\Requests\Screenings\UpdateScreeningRequest;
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
