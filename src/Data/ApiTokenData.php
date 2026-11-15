<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * The server reveals the plaintext token once, on the issue response. On a
 * listed token `$plainTextToken` is null.
 */
final readonly class ApiTokenData
{
    use SerializesToArray;

    /**
     * @param  array<string>  $abilities  `resource:verb` strings.
     */
    public function __construct(
        public string $id,
        public ?string $name,
        public array $abilities,
        public ?string $lastUsedAt,
        public ?string $createdAt,
        public ?string $plainTextToken,
    ) {}

    /** @param  array<string, mixed>  $data */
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
