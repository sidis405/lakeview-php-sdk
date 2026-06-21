<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use Spatie\LaravelData\Data;

/**
 * Flat DTO for an API Token resource.
 *
 * Projects the JSON:API `api-tokens` envelope onto flat properties. The list and
 * issue surfaces share this shape; the plaintext token value is revealed exactly
 * once at issue time and is carried on `$plainTextToken`. On a listed token the
 * server never includes the plaintext, so `$plainTextToken` is null. All JSON:API
 * knowledge lives only in {@see fromJsonApi()}.
 */
class ApiTokenData extends Data
{
    /**
     * @param  array<string>  $abilities  The `resource:verb` ability strings the token was minted with.
     */
    public function __construct(
        public readonly string $id,
        public readonly ?string $name,
        public readonly array $abilities,
        public readonly ?string $lastUsedAt,
        public readonly ?string $createdAt,
        public readonly ?string $plainTextToken,
    ) {}

    /**
     * Flatten a JSON:API `api-tokens` resource object into a flat DTO.
     *
     * The `token` attribute is present only on the issue response and carries the
     * one-time plaintext value; it is absent on every listed token.
     *
     * @param  array<string, mixed>  $data  The `data` object from the JSON:API envelope.
     */
    public static function fromJsonApi(array $data): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        $abilities = $attrs['abilities'] ?? [];

        return new self(
            id: (string) $data['id'],
            name: isset($attrs['name']) ? (string) $attrs['name'] : null,
            abilities: is_array($abilities) ? array_values($abilities) : [(string) $abilities],
            lastUsedAt: isset($attrs['last_used_at']) ? (string) $attrs['last_used_at'] : null,
            createdAt: isset($attrs['created_at']) ? (string) $attrs['created_at'] : null,
            plainTextToken: isset($attrs['token']) ? (string) $attrs['token'] : null,
        );
    }
}
