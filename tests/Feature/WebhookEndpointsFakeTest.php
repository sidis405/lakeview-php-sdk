<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\WebhookDeadLetterData;
use Lakeview\Sdk\Data\WebhookDeliveryAttemptData;
use Lakeview\Sdk\Data\WebhookEndpointData;
use Lakeview\Sdk\Data\WebhookSecretData;
use Lakeview\Sdk\Facades\Lakeview;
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
use Saloon\Http\PendingRequest;
use Saloon\Laravel\Facades\Saloon;

it('flattens a webhook endpoint envelope into a flat DTO', function (): void {
    Saloon::fake([
        GetWebhookEndpointRequest::class => MockResponse::make(['data' => webhookEndpointResource()], 200),
    ]);

    $connector = fakeConnector();
    $endpoint = $connector->send(new GetWebhookEndpointRequest('whe-1'))->dto();

    expect($endpoint)->toBeInstanceOf(WebhookEndpointData::class)
        ->and($endpoint->id)->toBe('whe-1')
        ->and($endpoint->url)->toBe('https://example.com/webhooks/lakeview')
        ->and($endpoint->subscriptions)->toBe(['video.*', 'upload.completed'])
        ->and($endpoint->status)->toBe('active')
        ->and($endpoint->isDefault)->toBeFalse()
        ->and($endpoint->createdAt)->toBe('2025-01-15T10:00:00+00:00')
        ->and($endpoint->updatedAt)->toBe('2025-01-15T10:05:00+00:00')
        ->and($endpoint->signingSecret)->toBeNull();
});

it('lists webhook endpoints into a list of flat DTOs', function (): void {
    Saloon::fake([
        ListWebhookEndpointsRequest::class => MockResponse::make([
            'data' => [
                webhookEndpointResource(),
                ['id' => 'whe-2'] + webhookEndpointResource(['url' => 'https://other.test/hook']),
            ],
        ], 200),
    ]);

    $list = Lakeview::webhookEndpoints()->list();

    expect($list)->toHaveCount(2)
        ->and($list[0])->toBeInstanceOf(WebhookEndpointData::class)
        ->and($list[0]->id)->toBe('whe-1');

    Saloon::assertSent(ListWebhookEndpointsRequest::class);
});

it('creates a webhook endpoint and returns the flat DTO', function (): void {
    Saloon::fake([
        CreateWebhookEndpointRequest::class => MockResponse::make([
            'data' => webhookEndpointResource(['signing_secret' => 'whsec_live_abc123']),
        ], 201),
    ]);

    $endpoint = Lakeview::webhookEndpoints()->create([
        'url' => 'https://example.com/webhooks/lakeview',
        'subscriptions' => ['video.*', 'upload.completed'],
        'status' => 'active',
    ]);

    expect($endpoint)->toBeInstanceOf(WebhookEndpointData::class)
        ->and($endpoint->id)->toBe('whe-1')
        ->and($endpoint->signingSecret)->toBe('whsec_live_abc123');

    Saloon::assertSent(fn (CreateWebhookEndpointRequest $request): bool => $request->body()->all()['url'] === 'https://example.com/webhooks/lakeview'
        && $request->body()->all()['subscriptions'] === ['video.*', 'upload.completed']);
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

    Saloon::assertSent(fn (UpdateWebhookEndpointRequest $request): bool => $request->body()->all()['subscriptions'] === ['*']);
});

it('deletes a webhook endpoint and returns void on 204', function (): void {
    Saloon::fake([
        DeleteWebhookEndpointRequest::class => MockResponse::make([], 204),
    ]);

    $result = Lakeview::webhookEndpoints()->delete('whe-1');

    expect($result)->toBeNull();

    Saloon::assertSent(DeleteWebhookEndpointRequest::class);
});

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

it('lists webhook dead letters into a list of flat DTOs', function (): void {
    Saloon::fake([
        ListWebhookDeadLettersRequest::class => MockResponse::make(listPage(
            [webhookDeadLetterResource('dl-1'), webhookDeadLetterResource('dl-2')],
            1,
            1,
            'https://lakeview.test/api/v1/account/webhook/dead-letters',
        ), 200),
    ]);

    $list = Lakeview::webhookEndpoints()->deadLetters();

    expect($list)->toHaveCount(2);

    $first = $list[0];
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

it('lists delivery attempts and maps nullable fields', function (): void {
    Saloon::fake([
        ListWebhookDeliveryAttemptsRequest::class => MockResponse::make(listPage([
            webhookDeliveryAttemptResource('da-1'),
            webhookDeliveryAttemptResource('da-2', [
                'attempt_number' => 2,
                'http_status_code' => null,
                'response_time_ms' => null,
                'error_message' => 'Connection refused',
            ]),
        ], 1, 1, 'https://lakeview.test/api/v1/account/webhook/delivery-attempts'), 200),
    ]);

    $list = Lakeview::webhookEndpoints()->deliveryAttempts();

    expect($list)->toHaveCount(2);

    $ok = $list[0];
    expect($ok)->toBeInstanceOf(WebhookDeliveryAttemptData::class)
        ->and($ok->id)->toBe('da-1')
        ->and($ok->attemptNumber)->toBe(1)
        ->and($ok->httpStatusCode)->toBe(200)
        ->and($ok->responseTimeMs)->toBe(142)
        ->and($ok->errorMessage)->toBeNull();

    $failed = $list[1];
    expect($failed->attemptNumber)->toBe(2)
        ->and($failed->httpStatusCode)->toBeNull()
        ->and($failed->responseTimeMs)->toBeNull()
        ->and($failed->errorMessage)->toBe('Connection refused');
});

it('walks every page of dead letters and delivery attempts', function (): void {
    $dead = 'https://lakeview.test/api/v1/account/webhook/dead-letters';
    $attempts = 'https://lakeview.test/api/v1/account/webhook/delivery-attempts';

    Saloon::fake([
        ListWebhookDeadLettersRequest::class => function (PendingRequest $request) use ($dead): MockResponse {
            $page = (int) $request->query()->get('page');

            return MockResponse::make(listPage([webhookDeadLetterResource("dl-{$page}")], $page, 2, $dead), 200);
        },
        ListWebhookDeliveryAttemptsRequest::class => function (PendingRequest $request) use ($attempts): MockResponse {
            $page = (int) $request->query()->get('page');

            return MockResponse::make(listPage([webhookDeliveryAttemptResource("da-{$page}")], $page, 2, $attempts), 200);
        },
    ]);

    $endpoints = Lakeview::webhookEndpoints();

    expect(array_map(fn (WebhookDeadLetterData $d): string => $d->id, $endpoints->deadLetters()))->toBe(['dl-1', 'dl-2'])
        ->and(array_map(fn (WebhookDeliveryAttemptData $d): string => $d->id, $endpoints->deliveryAttempts()))->toBe(['da-1', 'da-2']);
});
