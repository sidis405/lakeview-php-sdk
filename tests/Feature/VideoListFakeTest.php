<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\VideoData;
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
