<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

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
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = WireAttributes::ofResource($data);

        return new self(
            id: $attrs->id(),
            name: $attrs->nullableString('name'),
            abilities: array_values($attrs->array('abilities')),
            lastUsedAt: $attrs->nullableString('last_used_at'),
            createdAt: $attrs->nullableString('created_at'),
        );
    }
}
