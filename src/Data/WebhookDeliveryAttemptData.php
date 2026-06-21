<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use Spatie\LaravelData\Data;

/**
 * Flat DTO for a single webhook delivery attempt in the delivery log.
 *
 * Records one outbound POST against a subscribed endpoint: which event it
 * carried, its attempt number, the HTTP status the destination returned, the
 * round-trip latency, and the transport error if it never reached a status.
 * `httpStatusCode`, `responseTimeMs`, and `errorMessage` are nullable because a
 * connection that never completed has none of them.
 *
 * All JSON:API knowledge lives only in {@see fromJsonApi()}.
 */
class WebhookDeliveryAttemptData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $eventId,
        public readonly int $attemptNumber,
        public readonly ?int $httpStatusCode,
        public readonly ?int $responseTimeMs,
        public readonly ?string $errorMessage,
        public readonly ?string $createdAt,
    ) {}

    /**
     * Flatten a JSON:API webhook-delivery-attempts resource into a flat DTO.
     *
     * @param  array<string, mixed>  $data  The `data` object from the JSON:API envelope.
     */
    public static function fromJsonApi(array $data): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        return new self(
            id: (string) $data['id'],
            eventId: (string) ($attrs['event_id'] ?? ''),
            attemptNumber: (int) ($attrs['attempt_number'] ?? 0),
            httpStatusCode: isset($attrs['http_status_code']) ? (int) $attrs['http_status_code'] : null,
            responseTimeMs: isset($attrs['response_time_ms']) ? (int) $attrs['response_time_ms'] : null,
            errorMessage: isset($attrs['error_message']) ? (string) $attrs['error_message'] : null,
            createdAt: isset($attrs['created_at']) ? (string) $attrs['created_at'] : null,
        );
    }
}
