<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

final readonly class AccountEmbedOriginsData
{
    use SerializesToArray;

    /**
     * @param  list<string>  $origins  `https://host[:port]` values, newest first.
     */
    public function __construct(
        public string $id,
        public array $origins,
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
