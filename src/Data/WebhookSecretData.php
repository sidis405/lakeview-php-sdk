<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use Spatie\LaravelData\Data;

/**
 * Flat DTO for a freshly minted or rotated webhook signing secret.
 *
 * The secret rotate endpoint returns the webhook-endpoints resource with the
 * plaintext `signing_secret` attribute populated. That attribute is emitted in
 * plaintext exactly once, at the moment the secret is minted or rotated, and is
 * never read back on a later show or list. This DTO carries the owning endpoint
 * id alongside that one-time secret so a consumer can persist it immediately.
 *
 * All JSON:API knowledge lives only in {@see fromJsonApi()}.
 */
class WebhookSecretData extends Data
{
    public function __construct(
        public readonly string $endpointId,
        public readonly string $signingSecret,
    ) {}

    /**
     * Flatten the rotate response (a webhook-endpoints resource bearing the
     * one-time `signing_secret`) into a flat DTO.
     *
     * @param  array<string, mixed>  $data  The `data` object from the JSON:API envelope.
     */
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
