<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use Spatie\LaravelData\Data;

/**
 * The full manifest returned by a video or library export.
 *
 * A manifest is a point-in-time snapshot of presigned GET URLs. Each URL is
 * signed on read, so a manifest fetched at T=0 carries URLs that expire at
 * T=`expiresInSeconds`. If a download outlives the expiry, the downloader
 * re-fetches the manifest (or re-polls the export Operation) to get freshly
 * signed URLs for the remaining objects — the `key` is stable across fetches
 * and serves as the durable identity for each object.
 *
 * `scope` is `"video"` for a single-video export and `"library"` for a
 * whole-account export. `tiers` are the tier filters that were applied (empty
 * means all tiers were returned).
 */
class ExportManifestData extends Data
{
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
     * Build a manifest from the plain (non-JSON:API) wire shape returned by
     * both `GET /videos/{id}/export` and the `meta.manifest` field of `GET /exports/{id}`.
     *
     * @param  array<string, mixed>  $manifest  The raw decoded manifest body.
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

    /**
     * Look up the presigned URL for the given storage key.
     *
     * Used by the downloader after a re-fetch to swap in the fresh URL for the
     * current object without iterating the full manifest again.
     */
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
