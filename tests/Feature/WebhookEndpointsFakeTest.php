<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\PaginatedCollection;
use Lakeview\Sdk\Data\WebhookDeadLetterData;
use Lakeview\Sdk\Data\WebhookDeliveryAttemptData;
use Lakeview\Sdk\Data\WebhookEndpointData;
use Lakeview\Sdk\Data\WebhookSecretData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Requests\WebhookEndpoints\CreateWebhookEndpointRequest;
use Lakeview\Sdk\Requests\WebhookEndpoints\DeleteWebhookEndpointRequest;
use Lakeview\Sdk\Requests\WebhookEndpoints\GetWebhookEndpointRequest;
use Lakeview\Sdk\Requests\WebhookEndpoints\ListWebhookDeadLettersRequest;
use Lakeview\Sdk\Requests\WebhookEndpoints\ListWebhookDeliveryAttemptsRequest;
use Lakeview\Sdk\Requests\WebhookEndpoints\ListWebhookEndpointsRequest;
use Lakeview\Sdk\Requests\WebhookEndpoints\ReplayWebhookDeadLetterRequest;
use Lakeview\Sdk\Requests\WebhookEndpoints\RotateWebhookEndpointSecretRequest;
use Lakeview\Sdk\Requests\WebhookEndpoints\UpdateWebhookEndpointRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

// ---------------------------------------------------------------------------
// Fixtures
// ---------------------------------------------------------------------------

function webhookEndpointResource(array $attributeOverrides = []): array
{
    return [
        'id' => 'whe-1',
        'type' => 'webhook-endpoints',
        'attributes' => array_merge([
            'url' => 'https://example.com/webhooks/lakeview',
            'subscriptions' => ['video.*', 'upload.completed'],
            'status' => 'active',
            'is_default' => false,
            'created_at' => '2025-01-15T10:00:00+00:00',
            'updated_at' => '2025-01-15T10:05:00+00:00',
        ], $attributeOverrides),
    ];
}

function webhookDeadLetterResource(string $id = 'dl-1'): array
{
    return [
        'id' => $id,
        'type' => 'webhook-dead-letters',
        'attributes' => [
            'event_id' => 'evt-7',
            'event_type' => 'video.created',
            'attempt_count' => 5,
            'error_history' => [
                ['attempt' => 1, 'error' => 'timeout'],
                ['attempt' => 2, 'error' => '503'],
            ],
            'payload' => ['data' => ['type' => 'video', 'id' => 'vid-1']],
            'created_at' => '2025-02-01T08:00:00+00:00',
        ],
    ];
}

function webhookDeliveryAttemptResource(string $id, array $attributeOverrides = []): array
{
    return [
        'id' => $id,
        'type' => 'webhook-delivery-attempts',
        'attributes' => array_merge([
            'event_id' => 'evt-7',
            'attempt_number' => 1,
            'http_status_code' => 200,
            'response_time_ms' => 142,
            'error_message' => null,
            'created_at' => '2025-02-01T08:00:00+00:00',
        ], $attributeOverrides),
    ];
}

// ---------------------------------------------------------------------------
// WebhookEndpointData — single-resource flattening
// ---------------------------------------------------------------------------

it('flattens a webhook endpoint envelope into a flat DTO', function (): void {
    Saloon::fake([
        GetWebhookEndpointRequest::class => MockResponse::make(['data' => webhookEndpointResource()], 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $endpoint = $connector->send(new GetWebhookEndpointRequest('whe-1'))->dto();

    expect($endpoint)->toBeInstanceOf(WebhookEndpointData::class)
        ->and($endpoint->id)->toBe('whe-1')
        ->and($endpoint->url)->toBe('https://example.com/webhooks/lakeview')
        ->and($endpoint->subscriptions)->toBe(['video.*', 'upload.completed'])
        ->and($endpoint->status)->toBe('active')
        ->and($endpoint->isDefault)->toBeFalse()
        ->and($endpoint->createdAt)->toBe('2025-01-15T10:00:00+00:00')
        ->and($endpoint->updatedAt)->toBe('2025-01-15T10:05:00+00:00');
});

it('does not expose raw JSON:API envelope fields on WebhookEndpointData', function (): void {
    $endpoint = WebhookEndpointData::fromJsonApi(webhookEndpointResource());

    $keys = array_keys($endpoint->toArray());

    expect($keys)->not->toContain('type')
        ->and($keys)->not->toContain('attributes')
        ->and($keys)->not->toContain('data');
});

// ---------------------------------------------------------------------------
// list / create / get / update / delete
// ---------------------------------------------------------------------------

it('lists webhook endpoints into a paginated collection of flat DTOs', function (): void {
    Saloon::fake([
        ListWebhookEndpointsRequest::class => MockResponse::make([
            'data' => [
                webhookEndpointResource(),
                ['id' => 'whe-2'] + webhookEndpointResource(['url' => 'https://other.test/hook']),
            ],
        ], 200),
    ]);

    $page = Lakeview::webhookEndpoints()->list();

    expect($page)->toBeInstanceOf(PaginatedCollection::class)
        ->and($page->items)->toHaveCount(2)
        ->and($page->items[0])->toBeInstanceOf(WebhookEndpointData::class)
        ->and($page->items[0]->id)->toBe('whe-1')
        ->and($page->nextUrl)->toBeNull();

    Saloon::assertSent(ListWebhookEndpointsRequest::class);
});

it('creates a webhook endpoint and returns the flat DTO', function (): void {
    Saloon::fake([
        CreateWebhookEndpointRequest::class => MockResponse::make(['data' => webhookEndpointResource()], 201),
    ]);

    $endpoint = Lakeview::webhookEndpoints()->create([
        'url' => 'https://example.com/webhooks/lakeview',
        'subscriptions' => ['video.*', 'upload.completed'],
        'status' => 'active',
    ]);

    expect($endpoint)->toBeInstanceOf(WebhookEndpointData::class)
        ->and($endpoint->id)->toBe('whe-1');

    Saloon::assertSent(function (CreateWebhookEndpointRequest $request): bool {
        return $request->body()->all()['url'] === 'https://example.com/webhooks/lakeview'
            && $request->body()->all()['subscriptions'] === ['video.*', 'upload.completed'];
    });
});

it('gets a webhook endpoint by id', function (): void {
    Saloon::fake([
        GetWebhookEndpointRequest::class => MockResponse::make(['data' => webhookEndpointResource()], 200),
    ]);

    $endpoint = Lakeview::webhookEndpoints()->get('whe-1');

    expect($endpoint->id)->toBe('whe-1');

    Saloon::assertSent(GetWebhookEndpointRequest::class);
});

it('updates a webhook endpoint with the full desired state', function (): void {
    Saloon::fake([
        UpdateWebhookEndpointRequest::class => MockResponse::make([
            'data' => webhookEndpointResource(['status' => 'disabled']),
        ], 200),
    ]);

    $endpoint = Lakeview::webhookEndpoints()->update('whe-1', [
        'url' => 'https://example.com/webhooks/lakeview',
        'subscriptions' => ['*'],
        'status' => 'disabled',
    ]);

    expect($endpoint->status)->toBe('disabled');

    Saloon::assertSent(function (UpdateWebhookEndpointRequest $request): bool {
        return $request->body()->all()['subscriptions'] === ['*'];
    });
});

it('deletes a webhook endpoint and returns void on 204', function (): void {
    Saloon::fake([
        DeleteWebhookEndpointRequest::class => MockResponse::make([], 204),
    ]);

    $result = Lakeview::webhookEndpoints()->delete('whe-1');

    expect($result)->toBeNull();

    Saloon::assertSent(DeleteWebhookEndpointRequest::class);
});

it('throws when deleting a missing webhook endpoint', function (): void {
    Saloon::fake([
        DeleteWebhookEndpointRequest::class => MockResponse::make(
            ['errors' => [['status' => '404', 'detail' => 'Not Found']]],
            404
        ),
    ]);

    Lakeview::webhookEndpoints()->delete('missing');
})->throws(LakeviewRequestException::class);

// ---------------------------------------------------------------------------
// secret rotation
// ---------------------------------------------------------------------------

it('rotates the signing secret and surfaces the one-time plaintext secret', function (): void {
    Saloon::fake([
        RotateWebhookEndpointSecretRequest::class => MockResponse::make([
            'data' => webhookEndpointResource(['signing_secret' => 'whsec_live_abc123']),
        ], 200),
    ]);

    $secret = Lakeview::webhookEndpoints()->rotateSecret('whe-1');

    expect($secret)->toBeInstanceOf(WebhookSecretData::class)
        ->and($secret->endpointId)->toBe('whe-1')
        ->and($secret->signingSecret)->toBe('whsec_live_abc123');

    Saloon::assertSent(RotateWebhookEndpointSecretRequest::class);
});

// ---------------------------------------------------------------------------
// dead letters
// ---------------------------------------------------------------------------

it('lists webhook dead letters into a paginated collection of flat DTOs', function (): void {
    Saloon::fake([
        ListWebhookDeadLettersRequest::class => MockResponse::make([
            'data' => [webhookDeadLetterResource('dl-1'), webhookDeadLetterResource('dl-2')],
        ], 200),
    ]);

    $page = Lakeview::webhookEndpoints()->deadLetters();

    expect($page)->toBeInstanceOf(PaginatedCollection::class)
        ->and($page->items)->toHaveCount(2);

    $first = $page->items[0];
    expect($first)->toBeInstanceOf(WebhookDeadLetterData::class)
        ->and($first->id)->toBe('dl-1')
        ->and($first->eventId)->toBe('evt-7')
        ->and($first->eventType)->toBe('video.created')
        ->and($first->attemptCount)->toBe(5)
        ->and($first->errorHistory)->toHaveCount(2)
        ->and($first->payload)->toBe(['data' => ['type' => 'video', 'id' => 'vid-1']])
        ->and($first->createdAt)->toBe('2025-02-01T08:00:00+00:00');
});

it('replays a dead letter and returns the flat DTO', function (): void {
    Saloon::fake([
        ReplayWebhookDeadLetterRequest::class => MockResponse::make([
            'data' => webhookDeadLetterResource('dl-1'),
        ], 202),
    ]);

    $deadLetter = Lakeview::webhookEndpoints()->replayDeadLetter('dl-1');

    expect($deadLetter)->toBeInstanceOf(WebhookDeadLetterData::class)
        ->and($deadLetter->id)->toBe('dl-1')
        ->and($deadLetter->eventId)->toBe('evt-7');

    Saloon::assertSent(ReplayWebhookDeadLetterRequest::class);
});

// ---------------------------------------------------------------------------
// delivery attempts
// ---------------------------------------------------------------------------

it('lists delivery attempts and maps nullable fields', function (): void {
    Saloon::fake([
        ListWebhookDeliveryAttemptsRequest::class => MockResponse::make([
            'data' => [
                webhookDeliveryAttemptResource('da-1'),
                webhookDeliveryAttemptResource('da-2', [
                    'attempt_number' => 2,
                    'http_status_code' => null,
                    'response_time_ms' => null,
                    'error_message' => 'Connection refused',
                ]),
            ],
        ], 200),
    ]);

    $page = Lakeview::webhookEndpoints()->deliveryAttempts();

    expect($page->items)->toHaveCount(2);

    $ok = $page->items[0];
    expect($ok)->toBeInstanceOf(WebhookDeliveryAttemptData::class)
        ->and($ok->id)->toBe('da-1')
        ->and($ok->attemptNumber)->toBe(1)
        ->and($ok->httpStatusCode)->toBe(200)
        ->and($ok->responseTimeMs)->toBe(142)
        ->and($ok->errorMessage)->toBeNull();

    $failed = $page->items[1];
    expect($failed->attemptNumber)->toBe(2)
        ->and($failed->httpStatusCode)->toBeNull()
        ->and($failed->responseTimeMs)->toBeNull()
        ->and($failed->errorMessage)->toBe('Connection refused');
});

// ---------------------------------------------------------------------------
// Endpoint resolution
// ---------------------------------------------------------------------------

it('resolves the correct endpoints relative to the versioned base URL', function (): void {
    $connector = new LakeviewConnector('https://example.test/api/v1');

    expect($connector->createPendingRequest(new ListWebhookEndpointsRequest)->getUrl())
        ->toBe('https://example.test/api/v1/webhook-endpoints')
        ->and($connector->createPendingRequest(new GetWebhookEndpointRequest('whe-1'))->getUrl())
        ->toBe('https://example.test/api/v1/webhook-endpoints/whe-1')
        ->and($connector->createPendingRequest(new RotateWebhookEndpointSecretRequest('whe-1'))->getUrl())
        ->toBe('https://example.test/api/v1/webhook-endpoints/whe-1/secret')
        ->and($connector->createPendingRequest(new DeleteWebhookEndpointRequest('whe-1'))->getUrl())
        ->toBe('https://example.test/api/v1/webhook-endpoints/whe-1')
        ->and($connector->createPendingRequest(new ListWebhookDeadLettersRequest)->getUrl())
        ->toBe('https://example.test/api/v1/account/webhook/dead-letters')
        ->and($connector->createPendingRequest(new ReplayWebhookDeadLetterRequest('dl-1'))->getUrl())
        ->toBe('https://example.test/api/v1/account/webhook/dead-letters/dl-1/replay')
        ->and($connector->createPendingRequest(new ListWebhookDeliveryAttemptsRequest)->getUrl())
        ->toBe('https://example.test/api/v1/account/webhook/delivery-attempts');
});

// ---------------------------------------------------------------------------
// Error handling
// ---------------------------------------------------------------------------

it('throws when the server returns a 422 for create', function (): void {
    Saloon::fake([
        CreateWebhookEndpointRequest::class => MockResponse::make(
            ['errors' => [['status' => '422', 'detail' => 'Unprocessable Entity']]],
            422
        ),
    ]);

    Lakeview::webhookEndpoints()->create(['url' => 'not-a-url', 'subscriptions' => []]);
})->throws(LogicException::class);
