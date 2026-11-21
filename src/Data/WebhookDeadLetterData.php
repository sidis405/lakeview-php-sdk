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
        $attrs = new WireAttributes((array) ($data['attributes'] ?? []));

        return new self(
            id: (string) $data['id'],
            eventId: $attrs->string('event_id'),
            eventType: $attrs->string('event_type'),
            attemptCount: $attrs->int('attempt_count'),
            errorHistory: $attrs->array('error_history'),
            payload: $attrs->array('payload'),
            createdAt: $attrs->nullableString('created_at'),
        );
    }
}
