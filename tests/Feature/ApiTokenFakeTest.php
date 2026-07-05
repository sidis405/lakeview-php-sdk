<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\ApiTokenData;
use Lakeview\Sdk\Data\PaginatedCollection;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Requests\ApiTokens\CreateApiTokenRequest;
use Lakeview\Sdk\Requests\ApiTokens\DeleteApiTokenRequest;
use Lakeview\Sdk\Requests\ApiTokens\ListApiTokensRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

// ---------------------------------------------------------------------------
// Fixtures
// ---------------------------------------------------------------------------

function tokenResource(string $id, string $name, array $abilities, ?string $plaintext = null): array
{
    $attributes = [
        'name' => $name,
        'abilities' => $abilities,
        'last_used_at' => '2026-06-20T12:00:00Z',
        'created_at' => '2026-06-01T09:00:00Z',
    ];

    if ($plaintext !== null) {
        $attributes['token'] = $plaintext;
    }

    return [
        'id' => $id,
        'type' => 'api-tokens',
        'attributes' => $attributes,
    ];
}

// ---------------------------------------------------------------------------
// ListApiTokensRequest — token listing
// ---------------------------------------------------------------------------

it('Lakeview::apiTokens()->list() flattens a token list response into a paginated collection of flat DTOs', function (): void {
    Saloon::fake([
        ListApiTokensRequest::class => MockResponse::make([
            'data' => [
                tokenResource('tok-1', 'CI deploy token', ['videos:read', 'uploads:write']),
                tokenResource('tok-2', 'Read only', ['account:read']),
            ],
        ], 200),
    ]);

    $page = Lakeview::apiTokens()->list();

    expect($page)->toBeInstanceOf(PaginatedCollection::class)
        ->and($page->items)->toHaveCount(2);

    $first = $page->items[0];
    expect($first)->toBeInstanceOf(ApiTokenData::class)
        ->and($first->id)->toBe('tok-1')
        ->and($first->name)->toBe('CI deploy token')
        ->and($first->abilities)->toBe(['videos:read', 'uploads:write'])
        ->and($first->lastUsedAt)->toBe('2026-06-20T12:00:00Z')
        ->and($first->createdAt)->toBe('2026-06-01T09:00:00Z');

    Saloon::assertSent(ListApiTokensRequest::class);
});

it('never exposes a plaintext token on a listed token', function (): void {
    Saloon::fake([
        ListApiTokensRequest::class => MockResponse::make([
            'data' => [tokenResource('tok-1', 'CI deploy token', ['videos:read'])],
        ], 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $page = $connector->send(new ListApiTokensRequest)->dto();

    expect($page->items[0]->plainTextToken)->toBeNull();
});

// ---------------------------------------------------------------------------
// CreateApiTokenRequest — issuing a token
// ---------------------------------------------------------------------------

it('Lakeview::apiTokens()->create() reveals the plaintext token once on the issue response', function (): void {
    Saloon::fake([
        CreateApiTokenRequest::class => MockResponse::make([
            'data' => tokenResource('tok-9', 'CI deploy token', ['videos:read'], 'lv_secret_plaintext_value'),
        ], 201),
    ]);

    $token = Lakeview::apiTokens()->create(['name' => 'CI deploy token', 'preset' => 'read-only']);

    expect($token)->toBeInstanceOf(ApiTokenData::class)
        ->and($token->id)->toBe('tok-9')
        ->and($token->name)->toBe('CI deploy token')
        ->and($token->plainTextToken)->toBe('lv_secret_plaintext_value');

    Saloon::assertSent(CreateApiTokenRequest::class);
});

it('sends the issue body as the JSON payload', function (): void {
    Saloon::fake([
        CreateApiTokenRequest::class => MockResponse::make([
            'data' => tokenResource('tok-9', 'CI deploy token', ['videos:read'], 'lv_secret'),
        ], 201),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $connector->send(new CreateApiTokenRequest(['name' => 'CI deploy token', 'abilities' => ['videos:read']]));

    Saloon::assertSent(function (CreateApiTokenRequest $request): bool {
        return $request->body()->all() === ['name' => 'CI deploy token', 'abilities' => ['videos:read']];
    });
});

it('throws when the issue endpoint returns a 422 validation error envelope', function (): void {
    Saloon::fake([
        CreateApiTokenRequest::class => MockResponse::make(
            ['errors' => [['status' => '422', 'detail' => 'Unprocessable Entity']]],
            422
        ),
    ]);

    Lakeview::apiTokens()->create(['name' => 'CI deploy token']);
})->throws(LogicException::class);

// ---------------------------------------------------------------------------
// DeleteApiTokenRequest — revoking a token
// ---------------------------------------------------------------------------

it('Lakeview::apiTokens()->revoke() sends DeleteApiTokenRequest and returns void on 204', function (): void {
    Saloon::fake([
        DeleteApiTokenRequest::class => MockResponse::make('', 204),
    ]);

    $result = Lakeview::apiTokens()->revoke('tok-7');

    expect($result)->toBeNull();

    Saloon::assertSent(DeleteApiTokenRequest::class);
});
