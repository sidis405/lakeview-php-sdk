<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Flat DTO for the account-wide embed-origin allowlist.
 */
class AccountEmbedOriginsData
{
    use SerializesToArray;

    /**
     * @param  list<string>  $origins  Origins (`https://host[:port]`) allowed to embed the account's videos, newest first.
     */
    public function __construct(
        public readonly string $id,
        public readonly array $origins,
    ) {}

    /**
     * Flatten a JSON:API account-embed-origins resource object into a flat DTO.
     *
     * @param  array<string, mixed>  $data  The `data` object from the JSON:API envelope.
     */
    public static function fromJsonApi(array $data): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        return new self(
            id: (string) ($data['id'] ?? ''),
            origins: array_values(array_map('strval', (array) ($attrs['origins'] ?? []))),
        );
    }
}
