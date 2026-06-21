<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use Spatie\LaravelData\Data;

/**
 * Flat DTO for a webhook endpoint resource.
 *
 * Projects the JSON:API envelope for a managed outbound webhook subscription
 * (the delivery URL, the subscription set that decides which events reach it,
 * the active/disabled status, whether it is the tenant default, and timestamps)
 * onto flat properties. The signing secret is never read back here; it is
 * surfaced exactly once on mint or rotation through {@see WebhookSecretData}.
 *
 * All JSON:API knowledge lives only in {@see fromJsonApi()}.
 */
class WebhookEndpointData extends Data
{
    /**
     * @param  array<string>  $subscriptions  Event subscription patterns from data.attributes.subscriptions.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $url,
        public readonly array $subscriptions,
        public readonly string $status,
        public readonly bool $isDefault,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    /**
     * Flatten a JSON:API webhook-endpoints resource into a flat DTO.
     *
     * @param  array<string, mixed>  $data  The `data` object from the JSON:API envelope.
     */
    public static function fromJsonApi(array $data): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        return new self(
            id: (string) $data['id'],
            url: (string) ($attrs['url'] ?? ''),
            subscriptions: array_values((array) ($attrs['subscriptions'] ?? [])),
            status: (string) ($attrs['status'] ?? ''),
            isDefault: (bool) ($attrs['is_default'] ?? false),
            createdAt: isset($attrs['created_at']) ? (string) $attrs['created_at'] : null,
            updatedAt: isset($attrs['updated_at']) ? (string) $attrs['updated_at'] : null,
        );
    }
}
