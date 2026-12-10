<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\VideoData;
use Lakeview\Sdk\Exceptions\ListPagingException;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\Videos\ListVideosRequest;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

it('Lakeview::videos()->list() sends the folder filter it is given', function (int|false|null $folderId, array $expectedQuery): void {
    Saloon::fake([ListVideosRequest::class => MockResponse::make(videoListPage([videoEnvelope()['data']]), 200)]);

    $videos = $folderId === false ? Lakeview::videos()->list() : Lakeview::videos()->list($folderId);

    expect($videos)->toHaveCount(1)
        ->and($videos[0])->toBeInstanceOf(VideoData::class)
        ->and($videos[0]->id)->toBe('vid-1');

    Saloon::assertSent(function (ListVideosRequest $request, Response $response) use ($expectedQuery): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::GET
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/videos'
            && $sent->query()->all() === $expectedQuery;
    });
})->with([
    'every video' => [false, ['page' => 1]],
    'not in any folder' => [null, ['filter[folder_id]' => 'null', 'page' => 1]],
    'directly in one folder' => [7, ['filter[folder_id]' => '7', 'page' => 1]],
]);

it('Lakeview::videos()->list() sends the tags filter it is given, alone or with a folder', function (int|false|null $folderId, array $tags, array $expectedQuery): void {
    Saloon::fake([ListVideosRequest::class => MockResponse::make(videoListPage([videoEnvelope()['data']]), 200)]);

    Lakeview::videos()->list($folderId, $tags);

    Saloon::assertSent(fn (ListVideosRequest $request, Response $response): bool => $response->getPendingRequest()->query()->all() === $expectedQuery);
})->with([
    'no tags' => [false, [], ['page' => 1]],
    'tags only' => [false, ['onboarding', 'product-demo'], ['filter[tags]' => 'onboarding,product-demo', 'page' => 1]],
    'tags in a folder' => [7, ['onboarding'], ['filter[folder_id]' => '7', 'filter[tags]' => 'onboarding', 'page' => 1]],
]);

it('Lakeview::videos()->list() sends the tags filter on every page', function (): void {
    Saloon::fake([
        ListVideosRequest::class => fn (PendingRequest $request): MockResponse => MockResponse::make(videoListPage([videoEnvelope()['data']], (int) $request->query()->get('page'), 2), 200),
    ]);

    Lakeview::videos()->list(tags: ['onboarding']);

    Saloon::assertSentCount(2);
    Saloon::assertSent(fn (ListVideosRequest $request, Response $response): bool => $response->getPendingRequest()->query()->all() === ['filter[tags]' => 'onboarding', 'page' => 2]);
});

it('Lakeview::videos()->list() walks every page and returns one list', function (): void {
    Saloon::fake([
        ListVideosRequest::class => function (PendingRequest $request): MockResponse {
            $page = (int) $request->query()->get('page');
            $video = videoEnvelope()['data'];
            $video['id'] = "vid-{$page}";

            return MockResponse::make(videoListPage([$video], $page, 3), 200);
        },
    ]);

    $videos = Lakeview::videos()->list();

    expect(array_map(fn (VideoData $video): string => $video->id, $videos))->toBe(['vid-1', 'vid-2', 'vid-3']);

    Saloon::assertSentCount(3);
});

/**
 * A fake Video list of two per page, read from `$ids` at the moment each page is asked for.
 *
 * @param  Closure(): list<string>  $ids
 */
function shiftingVideoList(Closure $ids): Closure
{
    $sent = 0;

    return function (PendingRequest $request) use ($ids, &$sent): MockResponse {
        $sent++;
        $all = $ids();
        $page = (int) $request->query()->get('page');
        $videos = array_map(function (string $id) use ($sent): array {
            $video = videoEnvelope()['data'];
            $video['id'] = $id;
            $video['attributes']['title'] = "{$id} as sent in response {$sent}";

            return $video;
        }, array_slice($all, ($page - 1) * 2, 2));
        $lastPage = max(1, (int) ceil(count($all) / 2));

        return MockResponse::make(listPage($videos, $page, $lastPage, 'https://lakeview.test/api/v1/videos', count($all)), 200);
    };
}

it('Lakeview::videos()->list() reads the list again when a Video is deleted between pages, so none is skipped', function (): void {
    // Page 1 is read before vid-a is deleted. Without a second read, vid-c moves
    // onto page 1 after it was read and never comes back.
    $requests = 0;
    Saloon::fake([
        ListVideosRequest::class => shiftingVideoList(function () use (&$requests): array {
            $requests++;

            return $requests === 1 ? ['vid-a', 'vid-b', 'vid-c', 'vid-d', 'vid-e'] : ['vid-b', 'vid-c', 'vid-d', 'vid-e'];
        }),
    ]);

    $videos = Lakeview::videos()->list();

    expect(array_map(fn (VideoData $video): string => $video->id, $videos))->toBe(['vid-b', 'vid-c', 'vid-d', 'vid-e']);
    Saloon::assertSentCount(4);
});

it('Lakeview::videos()->list() gives up, retryable, when the list gets shorter on every read', function (): void {
    $requests = 0;
    Saloon::fake([
        ListVideosRequest::class => shiftingVideoList(function () use (&$requests): array {
            $requests++;

            return array_map(fn (int $n): string => "vid-{$n}", range(1, 12 - $requests));
        }),
    ]);

    try {
        Lakeview::videos()->list();
        $this->fail('Expected ListPagingException.');
    } catch (ListPagingException $exception) {
        expect($exception->getMessage())->toContain('kept getting shorter')
            ->and($exception->retryable)->toBeTrue();
    }

    Saloon::assertSentCount(6);
});

it('Lakeview::videos()->list() does not read a list again because it grew between pages', function (): void {
    // A new Video only pushes the ones already read onto later pages, so none is missed.
    $requests = 0;
    Saloon::fake([
        ListVideosRequest::class => shiftingVideoList(function () use (&$requests): array {
            $requests++;

            return $requests === 1 ? ['vid-b', 'vid-c', 'vid-d'] : ['vid-a', 'vid-b', 'vid-c', 'vid-d'];
        }),
    ]);

    $videos = Lakeview::videos()->list();

    expect(array_map(fn (VideoData $video): string => $video->id, $videos))->toBe(['vid-b', 'vid-c', 'vid-d'])
        ->and($videos[1]->title)->toBe('vid-c as sent in response 2');
    Saloon::assertSentCount(2);
});

it('Lakeview::videos()->list() keeps the server order when new Videos push read ones onto the next page', function (): void {
    $requests = 0;
    Saloon::fake([
        ListVideosRequest::class => shiftingVideoList(function () use (&$requests): array {
            $requests++;

            return $requests === 1 ? ['vid-b', 'vid-c', 'vid-d'] : ['vid-x', 'vid-y', 'vid-z', 'vid-b', 'vid-c', 'vid-d'];
        }),
    ]);

    $videos = Lakeview::videos()->list();

    expect(array_map(fn (VideoData $video): string => $video->id, $videos))->toBe(['vid-z', 'vid-b', 'vid-c', 'vid-d']);
    Saloon::assertSentCount(3);
});

it('Lakeview::videos()->list() reads the list again when it grew and then got shorter between pages', function (): void {
    // vid-a is added before page 2 and vid-b deleted before page 3: the total ends where
    // page 1 left it, yet vid-e moved back onto page 2 after it was read.
    $requests = 0;
    Saloon::fake([
        ListVideosRequest::class => shiftingVideoList(function () use (&$requests): array {
            $requests++;

            return match ($requests) {
                1 => ['vid-b', 'vid-c', 'vid-d', 'vid-e', 'vid-f'],
                2 => ['vid-a', 'vid-b', 'vid-c', 'vid-d', 'vid-e', 'vid-f'],
                default => ['vid-a', 'vid-c', 'vid-d', 'vid-e', 'vid-f'],
            };
        }),
    ]);

    $videos = Lakeview::videos()->list();

    expect(array_map(fn (VideoData $video): string => $video->id, $videos))->toBe(['vid-a', 'vid-c', 'vid-d', 'vid-e', 'vid-f']);
    Saloon::assertSentCount(6);
});

it('Lakeview::videos()->list() gives up, retryable, when the list keeps growing past twice its size', function (): void {
    $requests = 0;
    Saloon::fake([
        ListVideosRequest::class => shiftingVideoList(function () use (&$requests): array {
            $requests++;

            // Stops growing after 10 requests, so a walk without the cap ends and fails here.
            return array_map(fn (int $n): string => "vid-{$n}", range(1, 4 * min($requests, 10)));
        }),
    ]);

    try {
        Lakeview::videos()->list();
        $this->fail('Expected ListPagingException.');
    } catch (ListPagingException $exception) {
        expect($exception->getMessage())->toContain('kept growing')
            ->and($exception->retryable)->toBeTrue();
    }

    Saloon::assertSentCount(4);
});

it('Lakeview::videos()->page() reads one page with the picker filters and says how many pages there are', function (): void {
    Saloon::fake([ListVideosRequest::class => MockResponse::make(videoListPage([videoEnvelope()['data']], page: 2, lastPage: 3), 200)]);

    $page = Lakeview::videos()->page(page: 2, folderId: 7, search: 'webinar', readyOnly: true, origin: 'live');

    expect($page->videos)->toHaveCount(1)
        ->and($page->videos[0]->thumbnailUrl)->toBe('https://media.example.test/thumbnails/thumbnail.jpg?X-Amz-Signature=abc')
        ->and($page->page)->toBe(2)
        ->and($page->lastPage)->toBe(3);

    Saloon::assertSentCount(1);
    Saloon::assertSent(fn (ListVideosRequest $request, Response $response): bool => $response->getPendingRequest()->query()->all() === [
        'filter[folder_id]' => '7',
        'filter[search]' => 'webinar',
        'filter[status]' => 'ready',
        'filter[origin]' => 'live',
        'page' => 2,
    ]);
});

it('Lakeview::videos()->page() asks for several origins and a folder with its subfolders, and reads the ready total', function (): void {
    $answer = videoListPage([videoEnvelope()['data']]);
    $answer['meta']['total'] = 5;
    $answer['meta']['ready_total'] = 3;
    Saloon::fake([ListVideosRequest::class => MockResponse::make($answer, 200)]);

    $page = Lakeview::videos()->page(folderId: 7, origin: ['uploaded', 'imported'], includeSubfolders: true);

    expect($page->total)->toBe(5)
        ->and($page->readyTotal)->toBe(3);

    Saloon::assertSent(fn (ListVideosRequest $request, Response $response): bool => $response->getPendingRequest()->query()->all() === [
        'filter[folder_id]' => '7',
        'filter[include_subfolders]' => 'true',
        'filter[origin]' => 'uploaded,imported',
        'page' => 1,
    ]);
});

it('Lakeview::videos()->page() sends no subfolder filter without a folder, and no origin filter for an empty list', function (int|string|false|null $folderId): void {
    Saloon::fake([ListVideosRequest::class => MockResponse::make(videoListPage([]), 200)]);

    Lakeview::videos()->page(folderId: $folderId, origin: [], includeSubfolders: true);

    Saloon::assertSent(fn (ListVideosRequest $request, Response $response): bool => ! array_key_exists('filter[include_subfolders]', $response->getPendingRequest()->query()->all())
        && ! array_key_exists('filter[origin]', $response->getPendingRequest()->query()->all()));
})->with(['every video' => [false], 'no folder' => [null]]);
