<?php

declare(strict_types=1);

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
            'created_at' => '2025-01-15T10:00:00.000000Z',
            'updated_at' => '2025-01-15T10:05:00.000000Z',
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
                ['attempt' => 1, 'status_code' => null, 'error_message' => 'timeout', 'occurred_at' => '2025-02-01T07:00:00.000000Z'],
                ['attempt' => 2, 'status_code' => 503, 'error_message' => null, 'occurred_at' => '2025-02-01T07:30:00.000000Z'],
            ],
            'payload' => ['data' => ['type' => 'video', 'id' => 'vid-1']],
            'created_at' => '2025-02-01T08:00:00.000000Z',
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
            'event' => 'video.updated',
            'attempt_number' => 1,
            'http_status_code' => 200,
            'response_time_ms' => 142,
            'error_message' => null,
            'created_at' => '2025-02-01T08:00:00.000000Z',
        ], $attributeOverrides),
    ];
}
