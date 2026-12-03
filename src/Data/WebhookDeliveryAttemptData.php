<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * `httpStatusCode` and `responseTimeMs` are null when the connection never
 * completed. `event` is the name of the event the attempt delivered, and null from a
 * Lakeview that does not send it yet.
 */
final readonly class WebhookDeliveryAttemptData
{
    use SerializesToArray;

    public function __construct(
        public string $id,
        public string $eventId,
        public int $attemptNumber,
        public ?int $httpStatusCode,
        public ?int $responseTimeMs,
        public ?string $errorMessage,
        public string $createdAt,
        public ?string $event = null,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = WireAttributes::ofResource($data);

        return new self(
            id: $attrs->id(),
            eventId: $attrs->string('event_id'),
            attemptNumber: $attrs->int('attempt_number'),
            httpStatusCode: $attrs->nullableInt('http_status_code'),
            responseTimeMs: $attrs->nullableInt('response_time_ms'),
            errorMessage: $attrs->nullableString('error_message'),
            createdAt: $attrs->string('created_at'),
            event: $attrs->nullableString('event'),
        );
    }
}
