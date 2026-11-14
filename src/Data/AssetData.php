<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * `$assetType` is `attributes.type`. The resource-level `type` is always
 * `assets` and is dropped.
 */
class AssetData
{
    use SerializesToArray;

    public function __construct(
        public readonly string $id,
        public readonly string $assetType,
        public readonly ?string $language,
        public readonly ?int $ordinal,
        public readonly string $status,
        public readonly string $origin,
    ) {}

    /** @param  array<string, mixed>  $item */
    public static function fromJsonApi(array $item): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $item['attributes'] ?? [];

        return new self(
            id: (string) ($item['id'] ?? ''),
            assetType: (string) ($attrs['type'] ?? ''),
            language: isset($attrs['language']) ? (string) $attrs['language'] : null,
            ordinal: isset($attrs['ordinal']) ? (int) $attrs['ordinal'] : null,
            status: (string) ($attrs['status'] ?? ''),
            origin: (string) ($attrs['origin'] ?? ''),
        );
    }
}
