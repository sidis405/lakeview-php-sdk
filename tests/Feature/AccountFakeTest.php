<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\StorageStatsData;
use Lakeview\Sdk\Data\UsageStatsData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Requests\Account\GetAccountStorageRequest;
use Lakeview\Sdk\Requests\Account\GetAccountUsageRequest;
use Saloon\Http\Faking\MockResponse;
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

it('flattens the storage sync status envelope into a flat DTO', function (): void {
    Saloon::fake([
        GetAccountStorageRequest::class => MockResponse::make(storageEnvelope(), 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $storage = $connector->send(new GetAccountStorageRequest)->dto();

    expect($storage)->toBeInstanceOf(StorageStatsData::class)
        ->and($storage->id)->toBe('storage-status')
        ->and($storage->levelBytes)->toBe(10_737_418_240)
        ->and($storage->ledgerBytes)->toBe(10_737_418_240)
        ->and($storage->driftBytes)->toBe(0)
        ->and($storage->inSync)->toBeTrue()
        ->and($storage->syncedAt)->toBe('2026-06-22T08:00:00Z');
});

it('surfaces counter drift when the level and ledger disagree', function (): void {
    Saloon::fake([
        GetAccountStorageRequest::class => MockResponse::make(storageEnvelope([
            'level_bytes' => 10_000,
            'ledger_bytes' => 9_500,
            'drift_bytes' => 500,
            'in_sync' => false,
        ]), 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $storage = $connector->send(new GetAccountStorageRequest)->dto();

    expect($storage->driftBytes)->toBe(500)
        ->and($storage->inSync)->toBeFalse();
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

it('resolves the correct endpoint for GetAccountStorageRequest', function (): void {
    $connector = new LakeviewConnector('https://example.test/api/v1');
    $pending = $connector->createPendingRequest(new GetAccountStorageRequest);

    expect($pending->getUrl())->toBe('https://example.test/api/v1/account/storage');
});

it('Lakeview::account()->storage() returns a StorageStatsData', function (): void {
    Saloon::fake([
        GetAccountStorageRequest::class => MockResponse::make(storageEnvelope(), 200),
    ]);

    $storage = Lakeview::account()->storage();

    expect($storage)->toBeInstanceOf(StorageStatsData::class)
        ->and($storage->inSync)->toBeTrue();

    Saloon::assertSent(GetAccountStorageRequest::class);
});

it('throws when the storage endpoint returns a 401 error envelope', function (): void {
    Saloon::fake([
        GetAccountStorageRequest::class => MockResponse::make(
            ['errors' => [['status' => '401', 'detail' => 'Unauthenticated']]],
            401
        ),
    ]);

    Lakeview::account()->storage();
})->throws(LogicException::class);

// ---------------------------------------------------------------------------
// GetAccountUsageRequest — usage meters
// ---------------------------------------------------------------------------

it('flattens the usage envelope into a flat DTO', function (): void {
    Saloon::fake([
        GetAccountUsageRequest::class => MockResponse::make(usageEnvelope(), 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $usage = $connector->send(new GetAccountUsageRequest)->dto();

    expect($usage)->toBeInstanceOf(UsageStatsData::class)
        ->and($usage->id)->toBe('account-usage')
        ->and($usage->meters)->toHaveCount(2)
        ->and($usage->meters[0]['key'])->toBe('storage')
        ->and($usage->liveStreaming)->toBeTrue();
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

it('resolves the correct endpoint for GetAccountUsageRequest', function (): void {
    $connector = new LakeviewConnector('https://example.test/api/v1');
    $pending = $connector->createPendingRequest(new GetAccountUsageRequest);

    expect($pending->getUrl())->toBe('https://example.test/api/v1/account/usage');
});

it('Lakeview::account()->usage() returns a UsageStatsData', function (): void {
    Saloon::fake([
        GetAccountUsageRequest::class => MockResponse::make(usageEnvelope(), 200),
    ]);

    $usage = Lakeview::account()->usage();

    expect($usage)->toBeInstanceOf(UsageStatsData::class)
        ->and($usage->meters)->toHaveCount(2);

    Saloon::assertSent(GetAccountUsageRequest::class);
});

// ---------------------------------------------------------------------------
// DTO envelope-leak guard
// ---------------------------------------------------------------------------

it('does not expose raw JSON:API envelope fields on the account DTOs', function (): void {
    $storageKeys = array_keys(StorageStatsData::fromJsonApi(storageEnvelope()['data'])->toArray());
    $usageKeys = array_keys(UsageStatsData::fromJsonApi(usageEnvelope()['data'])->toArray());

    foreach ([$storageKeys, $usageKeys] as $keys) {
        expect($keys)->not->toContain('type')
            ->and($keys)->not->toContain('attributes')
            ->and($keys)->not->toContain('data');
    }
});
