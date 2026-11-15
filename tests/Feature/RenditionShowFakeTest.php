<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\RenditionData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\Renditions\ShowRenditionRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

it('Lakeview::renditions()->get() flattens a single rendition envelope into RenditionData', function (): void {
    Saloon::fake([
        ShowRenditionRequest::class => MockResponse::make(['data' => renditionResource('rnd-1', 'video', '1080p', 5_000_000)], 200),
    ]);

    $rendition = Lakeview::renditions()->get('rnd-1');

    expect($rendition)->toBeInstanceOf(RenditionData::class)
        ->and($rendition->id)->toBe('rnd-1')
        ->and($rendition->kind)->toBe('video')
        ->and($rendition->resolutionLabel)->toBe('1080p')
        ->and($rendition->bitrate)->toBe(5_000_000)
        ->and($rendition->status)->toBe('ready');

    Saloon::assertSent(ShowRenditionRequest::class);
});
