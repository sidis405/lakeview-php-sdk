<?php

declare(strict_types=1);

use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Requests\GetCapabilitiesRequest;
use Lakeview\Sdk\Requests\Uploads\CreateUploadSessionRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

/**
 * The UUID shape the SDK mints for each idempotency key: 8-4-4-4-12 hex.
 */
const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';

function idempotencyCreateBody(): array
{
    return [
        'file_name' => 'demo.mp4',
        'file_size' => 8_388_608,
        'content_type' => 'video/mp4',
    ];
}

function idempotencyPlanEnvelope(): array
{
    return [
        'data' => [
            'id' => 'ups-1',
            'type' => 'upload_sessions',
            'attributes' => [
                'part_size' => 5_242_880,
                'presigned_urls' => [],
            ],
        ],
        'meta' => [],
    ];
}

it('stamps an Idempotency-Key on a mutating request', function (): void {
    $mock = Saloon::fake([
        CreateUploadSessionRequest::class => MockResponse::make(idempotencyPlanEnvelope(), 201),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $connector->send(new CreateUploadSessionRequest(idempotencyCreateBody()));

    $key = $mock->getLastPendingRequest()->headers()->get('Idempotency-Key');

    expect($key)->toBeString()
        ->and($key)->toMatch(UUID_PATTERN);
});

it('does not stamp an Idempotency-Key on a read request', function (): void {
    $mock = Saloon::fake([
        GetCapabilitiesRequest::class => MockResponse::make(['data' => ['type' => 'capabilities', 'attributes' => []]], 200),
    ]);

    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');
    $connector->send(new GetCapabilitiesRequest);

    expect($mock->getLastPendingRequest()->headers()->get('Idempotency-Key'))->toBeNull();
});

it('resends the same Idempotency-Key when a mutating request is retried', function (): void {
    $mock = Saloon::fake([
        MockResponse::make(['errors' => []], 503),
        MockResponse::make(idempotencyPlanEnvelope(), 201),
    ]);

    // tries: 2 so the 503 retries once and the 201 succeeds.
    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok', tries: 2, retryInterval: 0);
    $connector->send(new CreateUploadSessionRequest(idempotencyCreateBody()));

    $recorded = $mock->getRecordedResponses();

    expect($recorded)->toHaveCount(2);

    $firstKey = $recorded[0]->getPendingRequest()->headers()->get('Idempotency-Key');
    $secondKey = $recorded[1]->getPendingRequest()->headers()->get('Idempotency-Key');

    expect($firstKey)->toMatch(UUID_PATTERN)
        ->and($secondKey)->toBe($firstKey);
});

it('mints a distinct Idempotency-Key per request instance', function (): void {
    $first = new CreateUploadSessionRequest(idempotencyCreateBody());
    $second = new CreateUploadSessionRequest(idempotencyCreateBody());

    expect($first->idempotencyKey())->toMatch(UUID_PATTERN)
        ->and($second->idempotencyKey())->toMatch(UUID_PATTERN)
        ->and($first->idempotencyKey())->not->toBe($second->idempotencyKey());
});
