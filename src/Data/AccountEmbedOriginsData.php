<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

class AccountEmbedOriginsData
{
    use SerializesToArray;

    /**
     * @param  list<string>  $origins  `https://host[:port]` values, newest first.
     */
    public function __construct(
        public readonly string $id,
        public readonly array $origins,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        return new self(
            id: (string) ($data['id'] ?? ''),
            origins: array_values(array_map(strval(...), (array) ($attrs['origins'] ?? []))),
        );
    }
}
