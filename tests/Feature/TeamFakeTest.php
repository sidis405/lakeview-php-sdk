<?php

declare(strict_types=1);

use Lakeview\Sdk\Exceptions\MissingAbilityException;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\Team\AddTeamEmbedOriginRequest;
use Lakeview\Sdk\Requests\Team\GetTeamEmbedOriginsRequest;
use Lakeview\Sdk\Requests\Team\GetTeamOverageBudgetRequest;
use Lakeview\Sdk\Requests\Team\GetTeamStorageRequest;
use Lakeview\Sdk\Requests\Team\GetTeamUsageRequest;
use Lakeview\Sdk\Requests\Team\RemoveTeamEmbedOriginRequest;
use Lakeview\Sdk\Requests\Team\UpdateTeamOverageBudgetRequest;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

it('Lakeview::team()->storage() flattens the storage sync status envelope into a flat DTO', function (): void {
    Saloon::fake([
        GetTeamStorageRequest::class => MockResponse::make(storageEnvelope(), 200),
    ]);

    $storage = Lakeview::team()->storage();

    expect($storage->id)->toBe('storage-status')
        ->and($storage->levelBytes)->toBe(10_737_418_240)
        ->and($storage->ledgerBytes)->toBe(10_737_418_240)
        ->and($storage->driftBytes)->toBe(0)
        ->and($storage->inSync)->toBeTrue()
        ->and($storage->syncedAt)->toBe('2026-06-22T08:00:00Z');

    Saloon::assertSent(GetTeamStorageRequest::class);
});

it('leaves storage attributes null when the server omits them', function (): void {
    Saloon::fake([
        GetTeamStorageRequest::class => MockResponse::make([
            'data' => ['id' => 'storage-status', 'type' => 'storage-status'],
        ], 200),
    ]);

    $connector = fakeConnector();
    $storage = $connector->send(new GetTeamStorageRequest)->dto();

    expect($storage->levelBytes)->toBeNull()
        ->and($storage->ledgerBytes)->toBeNull()
        ->and($storage->driftBytes)->toBeNull()
        ->and($storage->inSync)->toBeNull()
        ->and($storage->syncedAt)->toBeNull();
});

it('Lakeview::team()->usage() flattens the usage envelope into a flat DTO', function (): void {
    Saloon::fake([
        GetTeamUsageRequest::class => MockResponse::make(usageEnvelope(), 200),
    ]);

    $usage = Lakeview::team()->usage();

    expect($usage->id)->toBe('team-usage')
        ->and($usage->meters)->toHaveCount(2)
        ->and($usage->meters[0]['meter'])->toBe('storage')
        ->and($usage->liveStreaming)->toBeTrue();

    Saloon::assertSent(GetTeamUsageRequest::class);
});

it('reads the live_streaming entitlement as false when disabled', function (): void {
    Saloon::fake([
        GetTeamUsageRequest::class => MockResponse::make(usageEnvelope([
            'entitlements' => ['live_streaming' => false],
        ]), 200),
    ]);

    $connector = fakeConnector();
    $usage = $connector->send(new GetTeamUsageRequest)->dto();

    expect($usage->liveStreaming)->toBeFalse();
});

it('leaves usage meters empty and entitlement null when the server omits them', function (): void {
    Saloon::fake([
        GetTeamUsageRequest::class => MockResponse::make([
            'data' => ['id' => 'team-usage', 'type' => 'team-usage'],
        ], 200),
    ]);

    $connector = fakeConnector();
    $usage = $connector->send(new GetTeamUsageRequest)->dto();

    expect($usage->meters)->toBe([])
        ->and($usage->liveStreaming)->toBeNull();
});

it('Lakeview::team()->overageBudget() fetches the overage budget into a flat DTO', function (): void {
    $body = [
        'data' => [
            'id' => 'team-1',
            'type' => 'team-overage-budget',
            'attributes' => [
                'budget_cents' => 25_000,
                'projected_overage_cents' => 21_000,
                'headroom_cents' => 4_000,
                'state' => 'warn',
            ],
        ],
    ];
    expect($body)->toMatchResponseSchema('get', '/v1/team/overage-budget', 200);
    Saloon::fake([GetTeamOverageBudgetRequest::class => MockResponse::make($body, 200)]);

    $budget = Lakeview::team()->overageBudget();

    expect($budget->id)->toBe('team-1')
        ->and($budget->budgetCents)->toBe(25_000)
        ->and($budget->projectedOverageCents)->toBe(21_000)
        ->and($budget->headroomCents)->toBe(4_000)
        ->and($budget->state)->toBe('warn');

    Saloon::assertSent(function (GetTeamOverageBudgetRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::GET
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/team/overage-budget';
    });
});

it('Lakeview::team()->updateOverageBudget(null) sends an explicit null to clear the budget', function (): void {
    $body = [
        'data' => [
            'id' => 'team-1',
            'type' => 'team-overage-budget',
            'attributes' => [
                'budget_cents' => null,
                'projected_overage_cents' => 21_000,
                'headroom_cents' => null,
                'state' => 'off',
            ],
        ],
    ];
    expect($body)->toMatchResponseSchema('post', '/v1/team/overage-budget', 200);
    Saloon::fake([UpdateTeamOverageBudgetRequest::class => MockResponse::make($body, 200)]);

    $budget = Lakeview::team()->updateOverageBudget(null);

    expect($budget->budgetCents)->toBeNull()
        ->and($budget->headroomCents)->toBeNull()
        ->and($budget->state)->toBe('off');

    Saloon::assertSent(function (UpdateTeamOverageBudgetRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::POST
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/team/overage-budget'
            && $sent->body()->all() === ['budget_dollars' => null];
    });
});

it('Lakeview::team()->embedOrigins() fetches the embed-origin allowlist in server order', function (array $origins): void {
    $body = [
        'data' => [
            'id' => '42',
            'type' => 'team-embed-origins',
            'attributes' => ['origins' => $origins],
        ],
    ];
    expect($body)->toMatchResponseSchema('get', '/v1/team/embed-origins', 200);
    Saloon::fake([GetTeamEmbedOriginsRequest::class => MockResponse::make($body, 200)]);

    $embedOrigins = Lakeview::team()->embedOrigins();

    expect($embedOrigins->id)->toBe('42')
        ->and($embedOrigins->origins)->toBe($origins);

    Saloon::assertSent(function (GetTeamEmbedOriginsRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::GET
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/team/embed-origins';
    });
})->with([
    'two origins' => [['https://shop.example.com', 'http://localhost:8080']],
    'no origins' => [[]],
]);

dataset('embed origin writes', [
    'add' => ['addEmbedOrigin', AddTeamEmbedOriginRequest::class, Method::POST, ['origin' => 'http://localhost:8080'], [], ['http://localhost:8080', 'https://shop.example.com']],
    'remove' => ['removeEmbedOrigin', RemoveTeamEmbedOriginRequest::class, Method::DELETE, [], ['origin' => 'http://localhost:8080'], ['https://shop.example.com', 'https://watch.example.com']],
]);

it('sends the embed origin and returns the Origin Allowlist in server order', function (
    string $operation,
    string $requestClass,
    Method $method,
    array $body,
    array $query,
    array $origins,
): void {
    $response = [
        'data' => [
            'id' => '42',
            'type' => 'team-embed-origins',
            'attributes' => ['origins' => $origins],
        ],
    ];

    expect($response)->toMatchResponseSchema(strtolower($method->value), '/v1/team/embed-origins', 200);
    Saloon::fake([$requestClass => MockResponse::make($response, 200)]);

    $embedOrigins = Lakeview::team()->{$operation}('http://localhost:8080');

    expect($embedOrigins->id)->toBe('42')
        ->and($embedOrigins->origins)->toBe($origins);

    Saloon::assertSent(function (Request $request, Response $response) use ($requestClass, $method, $body, $query): bool {
        $sent = $response->getPendingRequest();

        return $request instanceof $requestClass
            && $sent->getMethod() === $method
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/team/embed-origins'
            && ($sent->body()?->all() ?? []) === $body
            && $sent->query()->all() === $query
            && $sent->headers()->get('Idempotency-Key') !== null;
    });
})->with('embed origin writes');

it('throws when the API Token lacks the ability to change the Origin Allowlist', function (string $operation, string $requestClass, Method $method, array $body, array $query, array $origins): void {
    Saloon::fake([$requestClass => MockResponse::make([
        'errors' => [[
            'status' => '403',
            'code' => 'missing_ability',
            'title' => 'Missing ability',
            'detail' => 'The API Token requires origins:write.',
        ]],
    ], 403)]);

    expect(fn () => Lakeview::team()->{$operation}('http://localhost:8080'))
        ->toThrow(MissingAbilityException::class);
})->with('embed origin writes');
