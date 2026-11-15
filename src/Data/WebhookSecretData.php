<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use SensitiveParameter;

/**
 * The server sends the secret once, when it is created or rotated, and never again.
 * Store it straight away.
 */
final readonly class WebhookSecretData
{
    use SerializesToArray;

    public function __construct(
        public string $endpointId,
        #[SensitiveParameter] public string $signingSecret,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        return new self(
            endpointId: (string) $data['id'],
            signingSecret: (string) ($attrs['signing_secret'] ?? ''),
        );
    }
}
