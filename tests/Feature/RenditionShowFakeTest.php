<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\RenditionData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\Renditions\ShowRenditionRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

function renditionShowEnvelope(): array
{
    return [
        'data' => [
            'id' => 'rnd-1',
            'type' => 'renditions',
            'attributes' => [
                'kind' => 'hls',
                'resolution_label' => '1080p',
                'bitrate' => 5_000_000,
                'status' => 'ready',
            ],
        ],
    ];
}

it('Lakeview::renditions()->get() flattens a single rendition envelope into RenditionData', function (): void {
    Saloon::fake([
        ShowRenditionRequest::class => MockResponse::make(renditionShowEnvelope(), 200),
    ]);

    $rendition = Lakeview::renditions()->get('rnd-1');

    expect($rendition)->toBeInstanceOf(RenditionData::class)
        ->and($rendition->id)->toBe('rnd-1')
        ->and($rendition->kind)->toBe('hls')
        ->and($rendition->resolutionLabel)->toBe('1080p')
        ->and($rendition->bitrate)->toBe(5_000_000)
        ->and($rendition->status)->toBe('ready');

    Saloon::assertSent(ShowRenditionRequest::class);
});

it('throws when the server returns a 404 error envelope for renditions()->get()', function (): void {
    Saloon::fake([
        ShowRenditionRequest::class => MockResponse::make(
            ['errors' => [['status' => '404', 'detail' => 'Not Found']]],
            404
        ),
    ]);

    Lakeview::renditions()->get('missing');
})->throws(LogicException::class);
