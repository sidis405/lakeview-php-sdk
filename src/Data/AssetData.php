<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * `$assetType` is `attributes.type`. The resource-level `type` is always
 * `assets` and is dropped.
 */
final readonly class AssetData
{
    use SerializesToArray;

    public function __construct(
        public string $id,
        public string $assetType,
        public ?string $language,
        public ?int $ordinal,
        public string $status,
        public string $origin,
    ) {}

    /** @param  array<string, mixed>  $item */
    public static function fromJsonApi(array $item): self
    {
        $attrs = new WireAttributes((array) ($item['attributes'] ?? []));

        return new self(
            id: (string) ($item['id'] ?? ''),
            assetType: $attrs->string('type'),
            language: $attrs->nullableString('language'),
            ordinal: $attrs->nullableInt('ordinal'),
            status: $attrs->string('status'),
            origin: $attrs->string('origin'),
        );
    }
}
