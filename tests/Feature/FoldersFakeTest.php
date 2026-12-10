<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\FolderData;
use Lakeview\Sdk\Data\VideoData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\Folders\CreateFolderRequest;
use Lakeview\Sdk\Requests\Folders\DeleteFolderRequest;
use Lakeview\Sdk\Requests\Folders\GetFolderRequest;
use Lakeview\Sdk\Requests\Folders\ListFoldersRequest;
use Lakeview\Sdk\Requests\Folders\MoveFolderRequest;
use Lakeview\Sdk\Requests\Folders\UpdateFolderRequest;
use Lakeview\Sdk\Requests\Videos\CreateVideoRequest;
use Lakeview\Sdk\Requests\Videos\MoveVideoToFolderRequest;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

it('Lakeview::folders()->get() flattens the folder and sends the includes', function (): void {
    $video = videoEnvelope(['folder_id' => 7])['data'];

    Saloon::fake([
        GetFolderRequest::class => MockResponse::make([
            'data' => folderResource('7', 'drafts', 3, [
                'relationships' => [
                    'subfolders' => ['data' => [['id' => '9', 'type' => 'folders']]],
                    'videos' => ['data' => [['id' => 'vid-1', 'type' => 'videos']]],
                ],
            ]),
            'included' => [
                folderResource('9', 'old', 7),
                $video,
                // The parent is included too when asked for; it is not a subfolder.
                folderResource('3', 'root'),
            ],
        ], 200),
    ]);

    $folder = Lakeview::folders()->get('7', ['subfolders', 'videos']);

    expect($folder->id)->toBe('7')
        ->and($folder->name)->toBe('drafts')
        ->and($folder->parentId)->toBe(3)
        ->and($folder->createdAt)->toBe('2025-01-15T10:00:00Z')
        ->and($folder->updatedAt)->toBe('2025-01-15T10:05:00Z')
        ->and($folder->subfolders)->toHaveCount(1)
        ->and($folder->subfolders[0]->id)->toBe('9')
        ->and($folder->subfolders[0]->parentId)->toBe(7)
        ->and($folder->videos)->toHaveCount(1)
        ->and($folder->videos[0])->toBeInstanceOf(VideoData::class)
        ->and($folder->videos[0]->folderId)->toBe(7);

    Saloon::assertSent(function (GetFolderRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::GET
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/folders/7'
            && $sent->query()->all() === ['include' => 'subfolders,videos'];
    });
});

it('Lakeview::folders()->get() leaves subfolders and videos empty without includes', function (): void {
    Saloon::fake([GetFolderRequest::class => MockResponse::make(['data' => folderResource()], 200)]);

    $folder = Lakeview::folders()->get('7');

    expect($folder->parentId)->toBeNull()
        ->and($folder->subfolders)->toBe([])
        ->and($folder->videos)->toBe([]);
});

it('Lakeview::folders()->get() reads the subfolder and video counts', function (): void {
    Saloon::fake([GetFolderRequest::class => MockResponse::make([
        'data' => folderResource(),
        'meta' => ['subfolders_count' => 2, 'videos_count' => 5],
    ], 200)]);

    $folder = Lakeview::folders()->get('7');

    expect($folder->subfoldersCount)->toBe(2)
        ->and($folder->videosCount)->toBe(5);
});

it('Lakeview::folders()->list() reads how many Videos are directly in each folder; the subfolder count comes only with a folder read', function (): void {
    Saloon::fake([ListFoldersRequest::class => MockResponse::make(folderListPage([
        folderResource('7', 'drafts', null, ['meta' => ['videos_count' => 3]]),
        folderResource('8', 'reports', 7, ['meta' => ['videos_count' => 0]]),
    ]), 200)]);

    $folders = Lakeview::folders()->list();

    expect($folders[0]->videosCount)->toBe(3)
        ->and($folders[1]->videosCount)->toBe(0)
        ->and($folders[0]->subfoldersCount)->toBeNull();
});

it('sends the parent filter each folder list asks for', function (Closure $list, array $expectedQuery): void {
    Saloon::fake([ListFoldersRequest::class => MockResponse::make(folderListPage([folderResource('7', 'drafts'), folderResource('8', 'reports')]), 200)]);

    $folders = $list();

    expect(array_map(fn (FolderData $folder): string => $folder->id, $folders))->toBe(['7', '8']);

    Saloon::assertSent(function (ListFoldersRequest $request, Response $response) use ($expectedQuery): bool {
        $sent = $response->getPendingRequest();

        return $sent->getUrl() === 'https://withlakeview.com/api/v1/folders'
            && $sent->query()->all() === $expectedQuery;
    });
})->with([
    'list(): every folder' => [fn (): array => Lakeview::folders()->list(), ['page' => 1]],
    'topLevel()' => [fn (): array => Lakeview::folders()->topLevel(), ['filter[parent_id]' => 'null', 'page' => 1]],
    'inside() an int id' => [fn (): array => Lakeview::folders()->inside(7), ['filter[parent_id]' => '7', 'page' => 1]],
    'inside() a FolderData id' => [fn (): array => Lakeview::folders()->inside('7'), ['filter[parent_id]' => '7', 'page' => 1]],
]);

it('Lakeview::folders()->list() walks every page and returns one list', function (): void {
    Saloon::fake([
        ListFoldersRequest::class => function (PendingRequest $request): MockResponse {
            $page = (int) $request->query()->get('page');

            return MockResponse::make(folderListPage([folderResource((string) $page, "folder {$page}")], $page, 3), 200);
        },
    ]);

    $folders = Lakeview::folders()->list();

    expect(array_map(fn (FolderData $folder): string => $folder->id, $folders))->toBe(['1', '2', '3']);

    Saloon::assertSentCount(3);
});

it('Lakeview::folders()->create() sends the name and parent and returns the folder', function (): void {
    Saloon::fake([CreateFolderRequest::class => MockResponse::make(['data' => folderResource('8', 'reports', 7)], 201)]);

    $folder = Lakeview::folders()->create(['name' => 'reports', 'parent_id' => 7]);

    expect($folder->id)->toBe('8')
        ->and($folder->parentId)->toBe(7);

    Saloon::assertSent(function (CreateFolderRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::POST
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/folders'
            && $sent->body()->all() === ['name' => 'reports', 'parent_id' => 7];
    });
});

it('Lakeview::folders()->update() renames the folder', function (): void {
    Saloon::fake([UpdateFolderRequest::class => MockResponse::make(['data' => folderResource('7', 'renamed')], 200)]);

    $folder = Lakeview::folders()->update('7', ['name' => 'renamed']);

    expect($folder->name)->toBe('renamed');

    Saloon::assertSent(function (UpdateFolderRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::PATCH
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/folders/7'
            && $sent->body()->all() === ['name' => 'renamed'];
    });
});

it('Lakeview::folders()->move() sends the new parent, and an explicit null for the top level', function (?int $parentId): void {
    Saloon::fake([MoveFolderRequest::class => MockResponse::make(['data' => folderResource('7', 'drafts', $parentId)], 200)]);

    $folder = Lakeview::folders()->move('7', $parentId);

    expect($folder->parentId)->toBe($parentId);

    Saloon::assertSent(function (MoveFolderRequest $request, Response $response) use ($parentId): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::PATCH
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/folders/7/parent'
            && $sent->body()->all() === ['parent_id' => $parentId];
    });
})->with([
    'into a folder' => [3],
    'to the top level' => [null],
]);

it('Lakeview::folders()->delete() sends a DELETE', function (): void {
    Saloon::fake([DeleteFolderRequest::class => MockResponse::make([], 204)]);

    Lakeview::folders()->delete('7');

    Saloon::assertSent(function (DeleteFolderRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::DELETE
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/folders/7';
    });
});

it('Lakeview::videos()->moveToFolder() puts the video in a folder, or takes it out with null', function (?int $folderId): void {
    Saloon::fake([MoveVideoToFolderRequest::class => MockResponse::make(videoEnvelope(['folder_id' => $folderId]), 200)]);

    $video = Lakeview::videos()->moveToFolder('vid-1', $folderId);

    expect($video->folderId)->toBe($folderId);

    Saloon::assertSent(function (MoveVideoToFolderRequest $request, Response $response) use ($folderId): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::PUT
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/videos/vid-1/folder'
            && $sent->body()->all() === ['folder_id' => $folderId];
    });
})->with([
    'into a folder' => [7],
    'out of any folder' => [null],
]);

it('sends a whole-number string folder or field schema id as the integer Lakeview takes, any other as it is', function (Closure $send, string $request, array $expectedBody): void {
    Saloon::fake([
        MoveFolderRequest::class => MockResponse::make(['data' => folderResource('7', 'drafts', 3)], 200),
        MoveVideoToFolderRequest::class => MockResponse::make(videoEnvelope(['folder_id' => 7]), 200),
        CreateFolderRequest::class => MockResponse::make(['data' => folderResource('9', 'reports', 7)], 201),
        CreateVideoRequest::class => MockResponse::make(videoEnvelope(), 201),
    ]);

    $send();

    Saloon::assertSent(fn (Request $sent): bool => $sent instanceof $request && $sent->body()->all() === $expectedBody);
})->with([
    'folders()->move()' => [fn (): mixed => Lakeview::folders()->move('7', '3'), MoveFolderRequest::class, ['parent_id' => 3]],
    'videos()->moveToFolder()' => [fn (): mixed => Lakeview::videos()->moveToFolder('vid-1', '7'), MoveVideoToFolderRequest::class, ['folder_id' => 7]],
    'folders()->create()' => [fn (): mixed => Lakeview::folders()->create(['name' => 'reports', 'parent_id' => '7']), CreateFolderRequest::class, ['name' => 'reports', 'parent_id' => 7]],
    'videos()->create()' => [fn (): mixed => Lakeview::videos()->create(['title' => 'Demo', 'field_schema_id' => '12', 'custom_fields' => []]), CreateVideoRequest::class, ['title' => 'Demo', 'field_schema_id' => 12, 'custom_fields' => []]],
    'not digits, sent as it is' => [fn (): mixed => Lakeview::videos()->moveToFolder('vid-1', '01jh8q2b3c'), MoveVideoToFolderRequest::class, ['folder_id' => '01jh8q2b3c']],
    'too large for an integer, sent as it is' => [fn (): mixed => Lakeview::videos()->moveToFolder('vid-1', '99999999999999999999'), MoveVideoToFolderRequest::class, ['folder_id' => '99999999999999999999']],
]);
