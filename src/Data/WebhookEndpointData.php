<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use SensitiveParameter;

/**
 * The server reveals the signing secret once, on the create response, and again
 * on each rotation as WebhookSecretData. On any other read `$signingSecret` is null.
 */
final readonly class WebhookEndpointData
{
    use SerializesToArray;

    /**
     * @param  array<string>  $subscriptions
     */
    public function __construct(
        public string $id,
        public string $url,
        public array $subscriptions,
        public string $status,
        public bool $isDefault,
        public ?string $createdAt,
        public ?string $updatedAt,
        #[SensitiveParameter] public ?string $signingSecret = null,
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
            signingSecret: isset($attrs['signing_secret']) ? (string) $attrs['signing_secret'] : null,
        );
    }
}
