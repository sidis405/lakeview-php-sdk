<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

final readonly class UploadSessionData
{
    use SerializesToArray;

    public function __construct(
        public string $id,
        public string $fileName,
        public string $contentType,
        public int $fileSize,
        public int $partSize,
        public int $totalParts,
        public string $status,
        public ?string $videoId,
        public string $purpose,
        public ?string $targetVideoId,
        public ?string $createdAt,
        public ?string $updatedAt,
    ) {}

    /**
     * Required fields have no defaults, so a missing field raises a PHP warning instead of
     * quietly becoming zero.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromJsonApi(array $data): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        return new self(
            id: (string) $data['id'],
            fileName: (string) $attrs['file_name'],
            contentType: (string) ($attrs['content_type'] ?? ''),
            fileSize: (int) $attrs['file_size'],
            partSize: (int) $attrs['part_size'],
            totalParts: (int) $attrs['total_parts'],
            status: (string) $attrs['status'],
            videoId: isset($attrs['video_id']) ? (string) $attrs['video_id'] : null,
            purpose: (string) ($attrs['purpose'] ?? ''),
            targetVideoId: isset($attrs['target_video_id']) ? (string) $attrs['target_video_id'] : null,
            createdAt: isset($attrs['created_at']) ? (string) $attrs['created_at'] : null,
            updatedAt: isset($attrs['updated_at']) ? (string) $attrs['updated_at'] : null,
        );
    }
}
