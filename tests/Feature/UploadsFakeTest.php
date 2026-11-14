<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\DuplicateContentData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\Uploads\CheckDuplicateUploadRequest;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

it('Lakeview::uploads()->checkDuplicate() sends the content hash and returns the matching Video', function (): void {
    $hash = str_repeat('ab', 32);
    $body = [
        'data' => [
            'id' => $hash,
            'type' => 'content-dedup-checks',
            'attributes' => [
                'duplicate' => true,
                'video' => ['id' => 'vid-1', 'title' => 'Product demo'],
            ],
        ],
    ];
    expect($body)->toMatchResponseSchema('get', '/v1/uploads/duplicate-check', 200);
    Saloon::fake([CheckDuplicateUploadRequest::class => MockResponse::make($body, 200)]);

    $check = Lakeview::uploads()->checkDuplicate($hash);

    expect($check)->toBeInstanceOf(DuplicateContentData::class)
        ->and($check->duplicate)->toBeTrue()
        ->and($check->video)->toBe(['id' => 'vid-1', 'title' => 'Product demo']);

    Saloon::assertSent(function (CheckDuplicateUploadRequest $request, Response $response) use ($hash): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::GET
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/uploads/duplicate-check'
            && $sent->query()->all() === ['content_hash' => $hash];
    });
});
