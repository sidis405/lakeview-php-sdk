<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

class UploadSessionData
{
    use SerializesToArray;

    public function __construct(
        public readonly string $id,
        public readonly string $fileName,
        public readonly string $contentType,
        public readonly int $fileSize,
        public readonly int $partSize,
        public readonly int $totalParts,
        public readonly string $status,
        public readonly ?string $videoId,
        public readonly string $purpose,
        public readonly ?string $targetVideoId,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    /**
     * Required fields have no defaults, so a malformed response raises a warning
     * instead of silent zeros.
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
