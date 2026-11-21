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
        $wire = new WireAttributes($manifest);
        $export = $wire->object('export');

        $counts = $wire->object('counts');

        /** @var list<array<string, mixed>> $rawVideos */
        $rawVideos = is_array($manifest['videos'] ?? null) ? array_values($manifest['videos']) : [];

        /** @var list<array<string, mixed>> $rawObjects */
        $rawObjects = is_array($manifest['objects'] ?? null) ? array_values($manifest['objects']) : [];

        return new self(
            scope: $export->string('scope'),
            tiers: $export->nullableArray('tiers') !== null ? $export->stringList('tiers') : [],
            expiresInSeconds: $export->int('expires_in_seconds'),
            videoCount: $counts->int('videos'),
            objectCount: $counts->int('objects'),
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
