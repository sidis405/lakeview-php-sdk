<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Carries no endpoint id. The server leaves it out, so a dead letter can't be used
 * to find or reach another account's endpoint.
 */
final readonly class WebhookDeadLetterData
{
    use SerializesToArray;

    /**
     * @param  array<int, mixed>  $errorHistory
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $id,
        public string $eventId,
        public string $eventType,
        public int $attemptCount,
        public array $errorHistory,
        public array $payload,
        public ?string $createdAt,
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
