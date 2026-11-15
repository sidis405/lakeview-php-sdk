<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use SensitiveParameter;

/**
 * Only the response that creates the token carries the token text. Store it then:
 * on a listed token `$plainTextToken` is null.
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
        #[SensitiveParameter] public ?string $plainTextToken,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        return new self(
            id: (string) $data['id'],
            name: isset($attrs['name']) ? (string) $attrs['name'] : null,
            abilities: array_values((array) ($attrs['abilities'] ?? [])),
            lastUsedAt: isset($attrs['last_used_at']) ? (string) $attrs['last_used_at'] : null,
            createdAt: isset($attrs['created_at']) ? (string) $attrs['created_at'] : null,
            plainTextToken: isset($attrs['token']) ? (string) $attrs['token'] : null,
        );
    }
}
