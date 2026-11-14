<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * URLs are signed on read and expire after `expiresInSeconds`. A download that
 * outlives that re-fetches the manifest; `key` is stable across fetches.
 *
 * Empty `tiers` means all tiers were returned.
 */
class ExportManifestData
{
    use SerializesToArray;

    /**
     * @param  list<string>  $tiers
     * @param  list<ExportVideoData>  $videos
     * @param  list<ExportObjectData>  $objects
     */
    public function __construct(
        public readonly string $scope,
        public readonly array $tiers,
        public readonly int $expiresInSeconds,
        public readonly int $videoCount,
        public readonly int $objectCount,
        public readonly array $videos,
        public readonly array $objects,
    ) {}

    /**
     * The manifest is plain JSON, not JSON:API.
     *
     * @param  array<string, mixed>  $manifest
     */
    public static function fromArray(array $manifest): self
    {
        /** @var array<string, mixed> $export */
        $export = is_array($manifest['export'] ?? null) ? $manifest['export'] : [];

        /** @var array<string, mixed> $counts */
        $counts = is_array($manifest['counts'] ?? null) ? $manifest['counts'] : [];

        /** @var list<array<string, mixed>> $rawVideos */
        $rawVideos = is_array($manifest['videos'] ?? null) ? array_values($manifest['videos']) : [];

        /** @var list<array<string, mixed>> $rawObjects */
        $rawObjects = is_array($manifest['objects'] ?? null) ? array_values($manifest['objects']) : [];

        /** @var list<string> $tiers */
        $tiers = is_array($export['tiers'] ?? null) ? array_values(array_map('strval', $export['tiers'])) : [];

        return new self(
            scope: (string) ($export['scope'] ?? ''),
            tiers: $tiers,
            expiresInSeconds: (int) ($export['expires_in_seconds'] ?? 0),
            videoCount: (int) ($counts['videos'] ?? 0),
            objectCount: (int) ($counts['objects'] ?? 0),
            videos: array_map(static fn (array $v): ExportVideoData => ExportVideoData::fromArray($v), $rawVideos),
            objects: array_map(static fn (array $o): ExportObjectData => ExportObjectData::fromArray($o), $rawObjects),
        );
    }

    public function urlForKey(string $key): ?string
    {
        foreach ($this->objects as $object) {
            if ($object->key === $key) {
                return $object->url;
            }
        }

        return null;
    }
}
