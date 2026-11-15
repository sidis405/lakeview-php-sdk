<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * The list of objects in an export. The server signs fresh object URLs each time the
 * manifest is fetched, and they expire after `expiresInSeconds`. A download that runs longer
 * fetches the manifest again and matches objects by `key`, which stays the same.
 *
 * Every export holds the Source (when the Video has one) and any Assets a person
 * uploaded. `tiers` lists what was added on top (`renditions`, `assets`); empty means
 * nothing was added.
 */
final readonly class ExportManifestData
{
    use SerializesToArray;

    /**
     * @param  list<string>  $tiers
     * @param  list<ExportVideoData>  $videos
     * @param  list<ExportObjectData>  $objects
     */
    public function __construct(
        public string $scope,
        public array $tiers,
        public int $expiresInSeconds,
        public int $videoCount,
        public int $objectCount,
        public array $videos,
        public array $objects,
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
        $tiers = is_array($export['tiers'] ?? null) ? array_values(array_map(strval(...), $export['tiers'])) : [];

        return new self(
            scope: (string) ($export['scope'] ?? ''),
            tiers: $tiers,
            expiresInSeconds: (int) ($export['expires_in_seconds'] ?? 0),
            videoCount: (int) ($counts['videos'] ?? 0),
            objectCount: (int) ($counts['objects'] ?? 0),
            videos: array_map(ExportVideoData::fromArray(...), $rawVideos),
            objects: array_map(ExportObjectData::fromArray(...), $rawObjects),
        );
    }

    /**
     * @return array<string, string> Presigned URL by object key.
     */
    public function urlsByKey(): array
    {
        return array_column($this->objects, 'url', 'key');
    }
}
