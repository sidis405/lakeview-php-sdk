<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use Spatie\LaravelData\Data;

/**
 * Flat DTO for a Video resource.
 *
 * All JSON:API envelope structure (`data.type`, `data.attributes`,
 * `data.relationships`, `meta.available_actions`) is projected onto flat
 * properties here. Consumers read `$video->title`, `$video->renditionIds`,
 * never the raw envelope. The JSON:API knowledge lives only in
 * {@see fromJsonApi()}.
 *
 * Relationship handling:
 * - `$renditionIds`, `$assetIds`, and `$latestProcessingJobId` are populated
 *   ONLY when the caller requested `?include=` (e.g. via
 *   `videos()->get($id, ['renditions', 'assets'])`). The server omits the
 *   `relationships` key entirely on a plain GET; defaults are empty arrays /
 *   null so a status-poll call never pays the cost of a compound document.
 * - `$renditions` is populated from the top-level `included` array when the
 *   caller requested `?include=renditions`; otherwise it is an empty array.
 */
class VideoData extends Data
{
    /**
     * @param  array<string>  $renditionIds  Resource-identifier IDs from relationships.renditions (only when ?include= was sent; default []).
     * @param  array<string>  $assetIds  Resource-identifier IDs from relationships.assets (only when ?include= was sent; default []).
     * @param  array<RenditionData>  $renditions  Full typed renditions from included (only when ?include=renditions; default []).
     * @param  array<string>  $availableActions  Action slugs from data.meta.available_actions.
     * @param  array<string, mixed>|null  $processingStages  Stage map from data.attributes.processing_stages.
     */
    public function __construct(
        public readonly string $id,
        public readonly bool $sourceFetchInProgress,
        public readonly string $title,
        public readonly ?string $description,
        public readonly string $status,
        public readonly ?string $archivedAt,
        public readonly ?string $archivedReason,
        public readonly ?string $orientation,
        public readonly ?int $duration,
        public readonly ?int $resolutionWidth,
        public readonly ?int $resolutionHeight,
        public readonly ?int $fileSize,
        public readonly ?string $mimeType,
        public readonly ?string $processingStatus,
        public readonly ?array $processingStages,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
        public readonly array $renditionIds,
        public readonly array $assetIds,
        public readonly ?string $latestProcessingJobId,
        public readonly array $renditions,
        public readonly array $availableActions,
    ) {}

    /**
     * Flatten a JSON:API Video resource and optional included resources into a
     * flat DTO.
     *
     * @param  array<string, mixed>  $data  The `data` object from the JSON:API envelope.
     * @param  array<int, array<string, mixed>>  $included  Top-level `included` array (when present).
     */
    public static function fromJsonApi(array $data, array $included = []): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        /** @var array<string, mixed> $relationships */
        $relationships = $data['relationships'] ?? [];

        /** @var array<string, mixed> $meta */
        $meta = $data['meta'] ?? [];

        $renditionIds = array_column(
            (array) ($relationships['renditions']['data'] ?? []),
            'id',
        );

        $assetIds = array_column(
            (array) ($relationships['assets']['data'] ?? []),
            'id',
        );

        $latestJobRef = $relationships['latestProcessingJob']['data'] ?? null;
        $latestProcessingJobId = is_array($latestJobRef) ? (string) ($latestJobRef['id'] ?? '') : null;

        // Build a lookup of included resources so compound documents can be
        // hydrated into typed DTOs without iterating the array repeatedly.
        /** @var array<string, array<string, array<string, mixed>>> $includedIndex */
        $includedIndex = [];
        foreach ($included as $resource) {
            $type = (string) ($resource['type'] ?? '');
            $rid = (string) ($resource['id'] ?? '');
            if ($type !== '' && $rid !== '') {
                $includedIndex[$type][$rid] = $resource;
            }
        }

        $renditions = [];
        foreach ($renditionIds as $rid) {
            if (isset($includedIndex['renditions'][$rid])) {
                $renditions[] = RenditionData::fromJsonApi($includedIndex['renditions'][$rid]);
            }
        }

        return new self(
            id: (string) $data['id'],
            sourceFetchInProgress: (bool) ($attrs['source_fetch_in_progress'] ?? false),
            title: (string) ($attrs['title'] ?? ''),
            description: isset($attrs['description']) ? (string) $attrs['description'] : null,
            status: (string) ($attrs['status'] ?? ''),
            archivedAt: isset($attrs['archived_at']) ? (string) $attrs['archived_at'] : null,
            archivedReason: isset($attrs['archived_reason']) ? (string) $attrs['archived_reason'] : null,
            orientation: isset($attrs['orientation']) ? (string) $attrs['orientation'] : null,
            duration: isset($attrs['duration']) ? (int) $attrs['duration'] : null,
            resolutionWidth: isset($attrs['resolution_width']) ? (int) $attrs['resolution_width'] : null,
            resolutionHeight: isset($attrs['resolution_height']) ? (int) $attrs['resolution_height'] : null,
            fileSize: isset($attrs['file_size']) ? (int) $attrs['file_size'] : null,
            mimeType: isset($attrs['mime_type']) ? (string) $attrs['mime_type'] : null,
            processingStatus: isset($attrs['processing_status']) ? (string) $attrs['processing_status'] : null,
            processingStages: isset($attrs['processing_stages']) && is_array($attrs['processing_stages'])
                ? $attrs['processing_stages']
                : null,
            createdAt: isset($attrs['created_at']) ? (string) $attrs['created_at'] : null,
            updatedAt: isset($attrs['updated_at']) ? (string) $attrs['updated_at'] : null,
            renditionIds: $renditionIds,
            assetIds: $assetIds,
            latestProcessingJobId: $latestProcessingJobId,
            renditions: $renditions,
            availableActions: (array) ($meta['available_actions'] ?? []),
        );
    }
}
