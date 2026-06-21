<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use Spatie\LaravelData\Data;

/**
 * Flat DTO for an Asset resource: a derived artifact attached to a Video (a
 * caption track, a thumbnail, and so on).
 *
 * Hydrated from a JSON:API `assets` resource object. The resource-level `type`
 * is always `assets` and is discarded; the asset's own kind lives in
 * `attributes.type` and is surfaced here as `$asset->assetType`. Consumers read
 * the flat fields, never the raw envelope. All JSON:API knowledge lives only in
 * {@see fromJsonApi()}.
 */
class AssetData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $assetType,
        public readonly ?string $language,
        public readonly ?int $ordinal,
        public readonly string $status,
        public readonly string $origin,
    ) {}

    /**
     * Flatten a JSON:API asset resource object into a flat DTO.
     *
     * @param  array<string, mixed>  $item  A single JSON:API resource object.
     */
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
