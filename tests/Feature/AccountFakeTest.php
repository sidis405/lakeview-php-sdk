<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\StorageStatsData;
use Lakeview\Sdk\Data\UsageStatsData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Requests\Account\GetAccountEmbedOriginsRequest;
use Lakeview\Sdk\Requests\Account\GetAccountOverageBudgetRequest;
use Lakeview\Sdk\Requests\Account\GetAccountStorageRequest;
use Lakeview\Sdk\Requests\Account\GetAccountUsageRequest;
use Lakeview\Sdk\Requests\Account\UpdateAccountOverageBudgetRequest;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

// ---------------------------------------------------------------------------
// Fixtures
// ---------------------------------------------------------------------------

function storageEnvelope(array $attributes = []): array
{
    return [
        'data' => [
            'id' => 'storage-status',
            'type' => 'storage-status',
            'attributes' => array_merge([
                'level_bytes' => 10_737_418_240,
                'ledger_bytes' => 10_737_418_240,
                'drift_bytes' => 0,
                'in_sync' => true,
                'synced_at' => '2026-06-22T08:00:00Z',
            ], $attributes),
        ],
    ];
}

function usageEnvelope(array $attributes = []): array
{
    return [
        'data' => [
            'id' => 'account-usage',
            'type' => 'account-usage',
            'attributes' => array_merge([
                'meters' => [
                    ['key' => 'storage', 'used' => 10_737_418_240, 'cap' => 107_374_182_400],
                    ['key' => 'processing', 'used' => 42, 'cap' => 1000],
                ],
                'entitlements' => [
                    'live_streaming' => true,
                ],
            ], $attributes),
        ],
    ];
}

// ---------------------------------------------------------------------------
// GetAccountStorageRequest — storage sync status
// ---------------------------------------------------------------------------

it('Lakeview::account()->storage() flattens the storage sync status envelope into a flat DTO', function (): void {
    Saloon::fake([
        GetAccountStorageRequest::class => MockResponse::make(storageEnvelope(), 200),
    ]);

    $storage = Lakeview::account()->storage();

    expect($storage)->toBeInstanceOf(StorageStatsData::class)
        ->and($storage->id)->toBe('storage-status')
        ->and($storage->levelBytes)->toBe(10_737_418_240)
        ->and($storage->ledgerBytes)->toBe(10_737_418_240)
        ->and($storage->driftBytes)->toBe(0)
        ->and($storage->inSync)->toBeTrue()
        ->and($storage->syncedAt)->toBe('2026-06-22T08:00:00Z');

    Saloon::assertSent(GetAccountStorageRequest::class);
});

it('leaves storage attributes null when the server omits them', function (): void {
    Saloon::fake([
        GetAccountStorageRequest::class => MockResponse::make([
            'data' => ['id' => 'storage-status', 'type' => 'storage-status'],
        ], 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $storage = $connector->send(new GetAccountStorageRequest)->dto();

    expect($storage->levelBytes)->toBeNull()
        ->and($storage->ledgerBytes)->toBeNull()
        ->and($storage->driftBytes)->toBeNull()
        ->and($storage->inSync)->toBeNull()
        ->and($storage->syncedAt)->toBeNull();
});

// ---------------------------------------------------------------------------
// GetAccountUsageRequest — usage meters
// ---------------------------------------------------------------------------

it('Lakeview::account()->usage() flattens the usage envelope into a flat DTO', function (): void {
    Saloon::fake([
        GetAccountUsageRequest::class => MockResponse::make(usageEnvelope(), 200),
    ]);

    $usage = Lakeview::account()->usage();

    expect($usage)->toBeInstanceOf(UsageStatsData::class)
        ->and($usage->id)->toBe('account-usage')
        ->and($usage->meters)->toHaveCount(2)
        ->and($usage->meters[0]['key'])->toBe('storage')
        ->and($usage->liveStreaming)->toBeTrue();

    Saloon::assertSent(GetAccountUsageRequest::class);
});

it('reads the live_streaming entitlement as false when disabled', function (): void {
    Saloon::fake([
        GetAccountUsageRequest::class => MockResponse::make(usageEnvelope([
            'entitlements' => ['live_streaming' => false],
        ]), 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $usage = $connector->send(new GetAccountUsageRequest)->dto();

    expect($usage->liveStreaming)->toBeFalse();
});

it('leaves usage meters empty and entitlement null when the server omits them', function (): void {
    Saloon::fake([
        GetAccountUsageRequest::class => MockResponse::make([
            'data' => ['id' => 'account-usage', 'type' => 'account-usage'],
        ], 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $usage = $connector->send(new GetAccountUsageRequest)->dto();

    expect($usage->meters)->toBe([])
        ->and($usage->liveStreaming)->toBeNull();
});

// ---------------------------------------------------------------------------
// Overage budget
// ---------------------------------------------------------------------------

it('Lakeview::account()->overageBudget() fetches the overage budget into a flat DTO', function (): void {
    $body = [
        'data' => [
            'id' => 'acct-1',
            'type' => 'account-overage-budget',
            'attributes' => [
                'budget_cents' => 25_000,
                'projected_overage_cents' => 21_000,
                'headroom_cents' => 4_000,
                'state' => 'warn',
            ],
        ],
    ];
    expect($body)->toMatchResponseSchema('get', '/v1/account/overage-budget', 200);
    Saloon::fake([GetAccountOverageBudgetRequest::class => MockResponse::make($body, 200)]);

    $budget = Lakeview::account()->overageBudget();

    expect($budget->id)->toBe('acct-1')
        ->and($budget->budgetCents)->toBe(25_000)
        ->and($budget->projectedOverageCents)->toBe(21_000)
        ->and($budget->headroomCents)->toBe(4_000)
        ->and($budget->state)->toBe('warn');

    Saloon::assertSent(function (GetAccountOverageBudgetRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::GET
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/account/overage-budget';
    });
});

it('Lakeview::account()->updateOverageBudget(null) sends an explicit null to clear the budget', function (): void {
    $body = [
        'data' => [
            'id' => 'acct-1',
            'type' => 'account-overage-budget',
            'attributes' => [
                'budget_cents' => null,
                'projected_overage_cents' => 21_000,
                'headroom_cents' => null,
                'state' => 'off',
            ],
        ],
    ];
    expect($body)->toMatchResponseSchema('post', '/v1/account/overage-budget', 200);
    Saloon::fake([UpdateAccountOverageBudgetRequest::class => MockResponse::make($body, 200)]);

    $budget = Lakeview::account()->updateOverageBudget(null);

    expect($budget->budgetCents)->toBeNull()
        ->and($budget->headroomCents)->toBeNull()
        ->and($budget->state)->toBe('off');

    Saloon::assertSent(function (UpdateAccountOverageBudgetRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::POST
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/account/overage-budget'
            && $sent->body()->all() === ['budget_dollars' => null]
            && $sent->headers()->get('Idempotency-Key') !== null;
    });
});

// ---------------------------------------------------------------------------
// Embed origins
// ---------------------------------------------------------------------------

it('Lakeview::account()->embedOrigins() fetches the embed-origin allowlist in server order', function (array $origins): void {
    $body = [
        'data' => [
            'id' => '42',
            'type' => 'account-embed-origins',
            'attributes' => ['origins' => $origins],
        ],
    ];
    expect($body)->toMatchResponseSchema('get', '/v1/account/embed-origins', 200);
    Saloon::fake([GetAccountEmbedOriginsRequest::class => MockResponse::make($body, 200)]);

    $embedOrigins = Lakeview::account()->embedOrigins();

    expect($embedOrigins->id)->toBe('42')
        ->and($embedOrigins->origins)->toBe($origins);

    Saloon::assertSent(function (GetAccountEmbedOriginsRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::GET
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/account/embed-origins';
    });
})->with([
    'two origins' => [['https://shop.example.com', 'http://localhost:8080']],
    'no origins' => [[]],
]);
