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
        $attrs = new WireAttributes((array) ($data['attributes'] ?? []));

        return new self(
            id: (string) $data['id'],
            name: $attrs->nullableString('name'),
            abilities: array_values($attrs->array('abilities')),
            lastUsedAt: $attrs->nullableString('last_used_at'),
            createdAt: $attrs->nullableString('created_at'),
            plainTextToken: $attrs->nullableString('token'),
        );
    }
}
