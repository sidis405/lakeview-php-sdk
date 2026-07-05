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

it('Lakeview::assets()->forVideo() flattens a video assets list into a paginated collection of flat AssetData', function (): void {
    Saloon::fake([
        ListVideoAssetsRequest::class => MockResponse::make([
            'data' => [
                assetResource('ast-1', 'caption', 'en', 0),
                assetResource('ast-2', 'caption', 'fr', 1),
            ],
        ], 200),
    ]);

    $page = Lakeview::assets()->forVideo('vid-1');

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

    Saloon::assertSent(ListVideoAssetsRequest::class);
});

// ---------------------------------------------------------------------------
// AttachAssetRequest — multipart caption upload
// ---------------------------------------------------------------------------

it('Lakeview::assets()->attach() attaches a caption asset and projects the created envelope into AssetData', function (): void {
    Saloon::fake([
        AttachAssetRequest::class => MockResponse::make([
            'data' => assetResource('ast-9', 'caption', 'en', null),
        ], 201),
    ]);

    $asset = Lakeview::assets()->attach('vid-1', 'en', "WEBVTT\n\n00:00.000 --> 00:01.000\nHi", 'captions.vtt');

    expect($asset)->toBeInstanceOf(AssetData::class)
        ->and($asset->id)->toBe('ast-9')
        ->and($asset->assetType)->toBe('caption')
        ->and($asset->language)->toBe('en')
        ->and($asset->ordinal)->toBeNull();

    Saloon::assertSent(AttachAssetRequest::class);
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

it('Lakeview::assets()->get() fetches a single asset and flattens it into AssetData', function (): void {
    Saloon::fake([
        GetAssetRequest::class => MockResponse::make([
            'data' => assetResource('ast-1', 'thumbnail', null, null),
        ], 200),
    ]);

    $asset = Lakeview::assets()->get('ast-1');

    expect($asset)->toBeInstanceOf(AssetData::class)
        ->and($asset->id)->toBe('ast-1')
        ->and($asset->assetType)->toBe('thumbnail')
        ->and($asset->language)->toBeNull()
        ->and($asset->ordinal)->toBeNull();

    Saloon::assertSent(GetAssetRequest::class);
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

it('throws when deleting an asset returns a 404 error envelope', function (): void {
    Saloon::fake([
        DeleteAssetRequest::class => MockResponse::make(
            ['errors' => [['status' => '404', 'detail' => 'Not Found']]],
            404
        ),
    ]);

    Lakeview::assets()->delete('missing');
})->throws(LogicException::class);
