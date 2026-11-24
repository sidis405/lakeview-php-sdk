<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\ApiTokenData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\ApiTokens\DeleteApiTokenRequest;
use Lakeview\Sdk\Requests\ApiTokens\ListApiTokensRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

it('Lakeview::apiTokens()->list() flattens a token list response into a list of flat DTOs', function (): void {
    Saloon::fake([
        ListApiTokensRequest::class => MockResponse::make([
            'data' => [
                tokenResource('tok-1', 'CI deploy token', ['videos:read', 'uploads:write']),
                tokenResource('tok-2', 'Read only', ['account:read']),
            ],
        ], 200),
    ]);

    $list = Lakeview::apiTokens()->list();

    expect($list)->toHaveCount(2);

    $first = $list[0];
    expect($first)->toBeInstanceOf(ApiTokenData::class)
        ->and($first->id)->toBe('tok-1')
        ->and($first->name)->toBe('CI deploy token')
        ->and($first->abilities)->toBe(['videos:read', 'uploads:write'])
        ->and($first->lastUsedAt)->toBe('2026-06-20T12:00:00Z')
        ->and($first->createdAt)->toBe('2026-06-01T09:00:00Z');

    Saloon::assertSent(ListApiTokensRequest::class);
});

it('Lakeview::apiTokens()->revoke() sends DeleteApiTokenRequest and returns void on 204', function (): void {
    Saloon::fake([
        DeleteApiTokenRequest::class => MockResponse::make('', 204),
    ]);

    $result = Lakeview::apiTokens()->revoke('tok-7');

    expect($result)->toBeNull();

    Saloon::assertSent(DeleteApiTokenRequest::class);
});
