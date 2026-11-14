<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * The signing secret is never read back; it appears once, on rotation, as
 * WebhookSecretData.
 */
class WebhookEndpointData
{
    use SerializesToArray;

    /**
     * @param  array<string>  $subscriptions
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

    /** @param  array<string, mixed>  $data */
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
