<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * No endpoint id: the server never serializes it because it is the IDOR boundary.
 */
class WebhookDeadLetterData
{
    use SerializesToArray;

    /**
     * @param  array<int, mixed>  $errorHistory
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly string $id,
        public readonly string $eventId,
        public readonly string $eventType,
        public readonly int $attemptCount,
        public readonly array $errorHistory,
        public readonly array $payload,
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
            eventType: (string) ($attrs['event_type'] ?? ''),
            attemptCount: (int) ($attrs['attempt_count'] ?? 0),
            errorHistory: (array) ($attrs['error_history'] ?? []),
            payload: (array) ($attrs['payload'] ?? []),
            createdAt: isset($attrs['created_at']) ? (string) $attrs['created_at'] : null,
        );
    }
}
