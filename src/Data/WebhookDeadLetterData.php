<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use Spatie\LaravelData\Data;

/**
 * Flat DTO for a webhook dead letter: an outbound delivery that exhausted every
 * retry.
 *
 * Carries the event identity, the per-attempt failure history, and the full
 * frozen event payload so a consumer can inspect what failed and replay it. The
 * owning endpoint FK is the IDOR boundary on the server and is never serialized.
 *
 * All JSON:API knowledge lives only in {@see fromJsonApi()}.
 */
class WebhookDeadLetterData extends Data
{
    /**
     * @param  array<int, mixed>  $errorHistory  Reconstructed per-attempt failure history.
     * @param  array<string, mixed>  $payload  The frozen event envelope that failed delivery.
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

    /**
     * Flatten a JSON:API webhook-dead-letters resource into a flat DTO.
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
            eventType: (string) ($attrs['event_type'] ?? ''),
            attemptCount: (int) ($attrs['attempt_count'] ?? 0),
            errorHistory: (array) ($attrs['error_history'] ?? []),
            payload: (array) ($attrs['payload'] ?? []),
            createdAt: isset($attrs['created_at']) ? (string) $attrs['created_at'] : null,
        );
    }
}
