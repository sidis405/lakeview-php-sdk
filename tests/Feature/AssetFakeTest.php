<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\AssetData;
use Lakeview\Sdk\Data\PaginatedCollection;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Requests\Assets\AttachAssetRequest;
use Lakeview\Sdk\Requests\Assets\DeleteAssetRequest;
use Lakeview\Sdk\Requests\Assets\GetAssetRequest;
use Lakeview\Sdk\Requests\Assets\ListVideoAssetsRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

const ASSET_UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';

function assetResource(string $id, string $type, ?string $language, ?int $ordinal): array
{
    return [
        'id' => $id,
        'type' => 'assets',
        'attributes' => [
            'type' => $type,
            'language' => $language,
            'ordinal' => $ordinal,
            'status' => 'ready',
            'origin' => 'manual',
        ],
    ];
}

// ---------------------------------------------------------------------------
// ListVideoAssetsRequest — paginated collection of flat DTOs
// ---------------------------------------------------------------------------

it('flattens a video assets list into a paginated collection of flat AssetData', function (): void {
    Saloon::fake([
        ListVideoAssetsRequest::class => MockResponse::make([
            'data' => [
                assetResource('ast-1', 'caption', 'en', 0),
                assetResource('ast-2', 'caption', 'fr', 1),
            ],
        ], 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $page = $connector->send(new ListVideoAssetsRequest('vid-1'))->dto();

    expect($page)->toBeInstanceOf(PaginatedCollection::class)
        ->and($page->items)->toHaveCount(2);

    $first = $page->items[0];
    expect($first)->toBeInstanceOf(AssetData::class)
        ->and($first->id)->toBe('ast-1')
        ->and($first->assetType)->toBe('caption')
        ->and($first->language)->toBe('en')
        ->and($first->ordinal)->toBe(0)
        ->and($first->status)->toBe('ready')
        ->and($first->origin)->toBe('manual');

    expect($page->nextUrl)->toBeNull()
        ->and($page->prevUrl)->toBeNull();
});

it('resolves the video-scoped assets endpoint relative to the versioned base URL', function (): void {
    $connector = new LakeviewConnector('https://example.test/api/v1');
    $pending = $connector->createPendingRequest(new ListVideoAssetsRequest('vid-1'));

    expect($pending->getUrl())->toBe('https://example.test/api/v1/videos/vid-1/assets');
});

// ---------------------------------------------------------------------------
// AttachAssetRequest — multipart caption upload
// ---------------------------------------------------------------------------

it('attaches a caption asset and projects the created envelope into AssetData', function (): void {
    Saloon::fake([
        AttachAssetRequest::class => MockResponse::make([
            'data' => assetResource('ast-9', 'caption', 'en', null),
        ], 201),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $asset = $connector
        ->send(new AttachAssetRequest('vid-1', 'en', "WEBVTT\n\n00:00.000 --> 00:01.000\nHi", 'captions.vtt'))
        ->dto();

    expect($asset)->toBeInstanceOf(AssetData::class)
        ->and($asset->id)->toBe('ast-9')
        ->and($asset->assetType)->toBe('caption')
        ->and($asset->language)->toBe('en')
        ->and($asset->ordinal)->toBeNull();
});

it('stamps an Idempotency-Key on the multipart attach request', function (): void {
    $mock = Saloon::fake([
        AttachAssetRequest::class => MockResponse::make([
            'data' => assetResource('ast-9', 'caption', 'en', null),
        ], 201),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $connector->send(new AttachAssetRequest('vid-1', 'en', 'WEBVTT', 'captions.vtt'));

    $key = $mock->getLastPendingRequest()->headers()->get('Idempotency-Key');

    expect($key)->toBeString()->and($key)->toMatch(ASSET_UUID_PATTERN);
});

it('sends the caption language and file as multipart body parts', function (): void {
    $mock = Saloon::fake([
        AttachAssetRequest::class => MockResponse::make([
            'data' => assetResource('ast-9', 'caption', 'en', null),
        ], 201),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $connector->send(new AttachAssetRequest('vid-1', 'en', "WEBVTT\n\nHi", 'captions.vtt'));

    $parts = $mock->getLastPendingRequest()->body()->all();

    expect($parts[0]->name)->toBe('language')
        ->and($parts[0]->value)->toBe('en')
        ->and($parts[1]->name)->toBe('file')
        ->and($parts[1]->value)->toBe("WEBVTT\n\nHi")
        ->and($parts[1]->filename)->toBe('captions.vtt');
});

// ---------------------------------------------------------------------------
// GetAssetRequest — single resource
// ---------------------------------------------------------------------------

it('fetches a single asset and flattens it into AssetData', function (): void {
    Saloon::fake([
        GetAssetRequest::class => MockResponse::make([
            'data' => assetResource('ast-1', 'thumbnail', null, null),
        ], 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $asset = $connector->send(new GetAssetRequest('ast-1'))->dto();

    expect($asset)->toBeInstanceOf(AssetData::class)
        ->and($asset->id)->toBe('ast-1')
        ->and($asset->assetType)->toBe('thumbnail')
        ->and($asset->language)->toBeNull()
        ->and($asset->ordinal)->toBeNull();
});

it('resolves the standalone asset endpoint relative to the versioned base URL', function (): void {
    $connector = new LakeviewConnector('https://example.test/api/v1');
    $pending = $connector->createPendingRequest(new GetAssetRequest('ast-1'));

    expect($pending->getUrl())->toBe('https://example.test/api/v1/assets/ast-1');
});

// ---------------------------------------------------------------------------
// DeleteAssetRequest — 204 No Content
// ---------------------------------------------------------------------------

it('deletes an asset against a 204 response without throwing', function (): void {
    Saloon::fake([
        DeleteAssetRequest::class => MockResponse::make('', 204),
    ]);

    Lakeview::assets()->delete('ast-1');

    Saloon::assertSent(DeleteAssetRequest::class);
});

it('stamps an Idempotency-Key on the delete request', function (): void {
    $mock = Saloon::fake([
        DeleteAssetRequest::class => MockResponse::make('', 204),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $connector->send(new DeleteAssetRequest('ast-1'));

    $key = $mock->getLastPendingRequest()->headers()->get('Idempotency-Key');

    expect($key)->toBeString()->and($key)->toMatch(ASSET_UUID_PATTERN);
});

it('throws when deleting an asset returns a 404 error envelope', function (): void {
    Saloon::fake([
        DeleteAssetRequest::class => MockResponse::make(
            ['errors' => [['status' => '404', 'detail' => 'Not Found']]],
            404
        ),
    ]);

    Lakeview::assets()->delete('missing');
})->throws(LogicException::class);

// ---------------------------------------------------------------------------
// AssetsResource — facade entry points
// ---------------------------------------------------------------------------

it('Lakeview::assets()->forVideo() sends ListVideoAssetsRequest and returns a paginated collection', function (): void {
    Saloon::fake([
        ListVideoAssetsRequest::class => MockResponse::make([
            'data' => [assetResource('ast-1', 'caption', 'en', 0)],
        ], 200),
    ]);

    $page = Lakeview::assets()->forVideo('vid-1');

    expect($page)->toBeInstanceOf(PaginatedCollection::class)
        ->and($page->items)->toHaveCount(1);

    Saloon::assertSent(ListVideoAssetsRequest::class);
});

it('Lakeview::assets()->attach() sends AttachAssetRequest and returns AssetData', function (): void {
    Saloon::fake([
        AttachAssetRequest::class => MockResponse::make([
            'data' => assetResource('ast-9', 'caption', 'en', null),
        ], 201),
    ]);

    $asset = Lakeview::assets()->attach('vid-1', 'en', 'WEBVTT', 'captions.vtt');

    expect($asset)->toBeInstanceOf(AssetData::class)->and($asset->id)->toBe('ast-9');

    Saloon::assertSent(AttachAssetRequest::class);
});

it('Lakeview::assets()->get() sends GetAssetRequest and returns AssetData', function (): void {
    Saloon::fake([
        GetAssetRequest::class => MockResponse::make([
            'data' => assetResource('ast-1', 'caption', 'en', 0),
        ], 200),
    ]);

    $asset = Lakeview::assets()->get('ast-1');

    expect($asset)->toBeInstanceOf(AssetData::class)->and($asset->id)->toBe('ast-1');

    Saloon::assertSent(GetAssetRequest::class);
});
