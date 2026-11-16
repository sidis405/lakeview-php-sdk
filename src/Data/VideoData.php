<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * The server omits relationships unless the request sends `?include=`, so
 * `$renditionIds`, `$assetIds`, `$latestProcessingJobId` and `$renditions` are
 * empty or null on a plain GET.
 */
final readonly class VideoData
{
    use SerializesToArray;

    /**
     * @param  array<string>  $renditionIds
     * @param  array<string>  $assetIds
     * @param  array<RenditionData>  $renditions
     * @param  array<string>  $availableActions
     * @param  array<string, mixed>|null  $processingStages
     */
    public function __construct(
        public string $id,
        public string $title,
        public ?string $description,
        public string $status,
        public ?string $archivedAt,
        public ?string $archivedReason,
        public ?string $replacedAt,
        public ?string $orientation,
        public ?int $duration,
        public ?int $resolutionWidth,
        public ?int $resolutionHeight,
        public ?int $fileSize,
        public ?string $mimeType,
        public ?string $processingStatus,
        public ?array $processingStages,
        public ?string $createdAt,
        public ?string $updatedAt,
        public array $renditionIds,
        public array $assetIds,
        public ?string $latestProcessingJobId,
        public array $renditions,
        public array $availableActions,
        // Last, with a default, so callers that build VideoData positionally keep working.
        public ?int $folderId = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $included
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
            title: (string) ($attrs['title'] ?? ''),
            description: isset($attrs['description']) ? (string) $attrs['description'] : null,
            status: (string) ($attrs['status'] ?? ''),
            archivedAt: isset($attrs['archived_at']) ? (string) $attrs['archived_at'] : null,
            archivedReason: isset($attrs['archived_reason']) ? (string) $attrs['archived_reason'] : null,
            replacedAt: isset($attrs['replaced_at']) ? (string) $attrs['replaced_at'] : null,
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
            folderId: isset($attrs['folder_id']) ? (int) $attrs['folder_id'] : null,
        );
    }
}
