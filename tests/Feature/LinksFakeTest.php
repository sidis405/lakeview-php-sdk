<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\FolderShareLinkData;
use Lakeview\Sdk\Data\PublicLinkData;
use Lakeview\Sdk\Data\WatchLinkData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\Folders\CreateFolderShareLinkRequest;
use Lakeview\Sdk\Requests\Folders\DeleteFolderShareLinkRequest;
use Lakeview\Sdk\Requests\Folders\ListFolderShareLinksRequest;
use Lakeview\Sdk\Requests\Videos\CreateWatchLinkRequest;
use Lakeview\Sdk\Requests\Videos\DeletePublicLinkRequest;
use Lakeview\Sdk\Requests\Videos\DeleteWatchLinkRequest;
use Lakeview\Sdk\Requests\Videos\GetPublicLinkRequest;
use Lakeview\Sdk\Requests\Videos\ListWatchLinksRequest;
use Lakeview\Sdk\Requests\Videos\TurnOnPublicLinkRequest;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

it('Lakeview::videos()->watchLinks() lists the active links without a url', function (): void {
    Saloon::fake([ListWatchLinksRequest::class => MockResponse::make(['data' => [watchLinkResource('wl-1'), watchLinkResource('wl-2')]], 200)]);

    $links = Lakeview::videos()->watchLinks('vid-1');

    expect($links)->toHaveCount(2)
        ->and($links[0])->toBeInstanceOf(WatchLinkData::class)
        ->and($links[0]->id)->toBe('wl-1')
        ->and($links[0]->label)->toBe('Client review')
        ->and($links[0]->viewerWatermark)->toBe('client@example.com')
        ->and($links[0]->status)->toBe('active')
        ->and($links[0]->expiresAt)->toBe('2026-07-08T09:00:00Z')
        ->and($links[0]->lastAccessedAt)->toBeNull()
        ->and($links[0]->createdAt)->toBe('2026-07-01T09:00:00Z')
        ->and($links[0]->url)->toBeNull();

    Saloon::assertSent(function (ListWatchLinksRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::GET
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/videos/vid-1/watch-links';
    });
});

it('Lakeview::videos()->createWatchLink() sends the payload and returns the link with its url', function (): void {
    Saloon::fake([CreateWatchLinkRequest::class => MockResponse::make(['data' => watchLinkResource('wl-9', 'https://withlakeview.com/w/abc')], 201)]);

    $payload = ['label' => 'Client review', 'viewer_watermark' => 'client@example.com', 'expiry' => '7d'];
    $link = Lakeview::videos()->createWatchLink('vid-1', $payload);

    expect($link->id)->toBe('wl-9')
        ->and($link->url)->toBe('https://withlakeview.com/w/abc');

    Saloon::assertSent(function (CreateWatchLinkRequest $request, Response $response) use ($payload): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::POST
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/videos/vid-1/watch-links'
            && $sent->body()->all() === $payload;
    });
});

it('Lakeview::videos()->revokeWatchLink() sends a DELETE for the link', function (): void {
    Saloon::fake([DeleteWatchLinkRequest::class => MockResponse::make([], 204)]);

    Lakeview::videos()->revokeWatchLink('wl-9');

    Saloon::assertSent(function (DeleteWatchLinkRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::DELETE
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/watch-links/wl-9';
    });
});

it('Lakeview::folders()->shareLinks() lists the active links without a url', function (): void {
    Saloon::fake([ListFolderShareLinksRequest::class => MockResponse::make(['data' => [folderShareLinkResource('fsl-1')]], 200)]);

    $links = Lakeview::folders()->shareLinks('7');

    expect($links)->toHaveCount(1)
        ->and($links[0])->toBeInstanceOf(FolderShareLinkData::class)
        ->and($links[0]->id)->toBe('fsl-1')
        ->and($links[0]->label)->toBe('Team review')
        ->and($links[0]->status)->toBe('active')
        ->and($links[0]->expiresAt)->toBeNull()
        ->and($links[0]->lastAccessedAt)->toBe('2026-07-02T09:00:00Z')
        ->and($links[0]->createdAt)->toBe('2026-07-01T09:00:00Z')
        ->and($links[0]->url)->toBeNull();

    Saloon::assertSent(function (ListFolderShareLinksRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::GET
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/folders/7/share-links';
    });
});

it('Lakeview::folders()->createShareLink() sends the payload and returns the link with its url', function (): void {
    Saloon::fake([CreateFolderShareLinkRequest::class => MockResponse::make(['data' => folderShareLinkResource('fsl-9', 'https://withlakeview.com/f/abc')], 201)]);

    $payload = ['label' => 'Team review', 'expiry' => 'none'];
    $link = Lakeview::folders()->createShareLink('7', $payload);

    expect($link->id)->toBe('fsl-9')
        ->and($link->url)->toBe('https://withlakeview.com/f/abc');

    Saloon::assertSent(function (CreateFolderShareLinkRequest $request, Response $response) use ($payload): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::POST
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/folders/7/share-links'
            && $sent->body()->all() === $payload;
    });
});

it('Lakeview::folders()->revokeShareLink() sends a DELETE for the link', function (): void {
    Saloon::fake([DeleteFolderShareLinkRequest::class => MockResponse::make([], 204)]);

    Lakeview::folders()->revokeShareLink('fsl-9');

    Saloon::assertSent(function (DeleteFolderShareLinkRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::DELETE
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/folder-share-links/fsl-9';
    });
});

it('Lakeview::videos()->publicLink() reads the link with its url', function (): void {
    Saloon::fake([GetPublicLinkRequest::class => MockResponse::make(['data' => publicLinkResource('pl-1')], 200)]);

    $link = Lakeview::videos()->publicLink('vid-1');

    expect($link)->toBeInstanceOf(PublicLinkData::class)
        ->and($link->id)->toBe('pl-1')
        ->and($link->url)->toBe('https://play.withlakeview.com/watch/abc')
        ->and($link->lastAccessedAt)->toBeNull()
        ->and($link->createdAt)->toBe('2026-07-01T09:00:00Z')
        ->and($link->teamId)->toBe(42)
        ->and($link->createdBy?->id)->toBe(7);

    Saloon::assertSent(function (GetPublicLinkRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::GET
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/videos/vid-1/public-link';
    });
});

it('Lakeview::videos()->turnOnPublicLink() sends a PUT and returns the link', function (): void {
    Saloon::fake([TurnOnPublicLinkRequest::class => MockResponse::make(['data' => publicLinkResource('pl-2')], 200)]);

    $link = Lakeview::videos()->turnOnPublicLink('vid-1');

    expect($link->id)->toBe('pl-2')
        ->and($link->url)->toBe('https://play.withlakeview.com/watch/abc');

    Saloon::assertSent(function (TurnOnPublicLinkRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::PUT
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/videos/vid-1/public-link';
    });
});

it('Lakeview::videos()->turnOffPublicLink() sends a DELETE for the link', function (): void {
    Saloon::fake([DeletePublicLinkRequest::class => MockResponse::make([], 204)]);

    Lakeview::videos()->turnOffPublicLink('vid-1');

    Saloon::assertSent(function (DeletePublicLinkRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::DELETE
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/videos/vid-1/public-link';
    });
});
