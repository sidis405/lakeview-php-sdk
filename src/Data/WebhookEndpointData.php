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
        $attrs = new WireAttributes((array) ($data['attributes'] ?? []));

        return new self(
            id: (string) $data['id'],
            url: $attrs->string('url'),
            subscriptions: array_values($attrs->array('subscriptions')),
            status: $attrs->string('status'),
            isDefault: $attrs->bool('is_default'),
            createdAt: $attrs->nullableString('created_at'),
            updatedAt: $attrs->nullableString('updated_at'),
            signingSecret: $attrs->nullableString('signing_secret'),
        );
    }
}
