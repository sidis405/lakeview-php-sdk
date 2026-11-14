<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * `httpStatusCode` and `responseTimeMs` are null when the connection never
 * completed.
 */
class WebhookDeliveryAttemptData
{
    use SerializesToArray;

    public function __construct(
        public readonly string $id,
        public readonly string $eventId,
        public readonly int $attemptNumber,
        public readonly ?int $httpStatusCode,
        public readonly ?int $responseTimeMs,
        public readonly ?string $errorMessage,
        public readonly ?string $createdAt,
    ) {}

    /** @param  array<string, mixed>  $data */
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
